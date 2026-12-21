<?php

declare(strict_types=1);

use MantisBat\CrmCore\Crm;
use MantisBat\CrmCore\CrmError;
use MantisBat\CrmCore\Database;
use MantisBat\CrmCore\Input;
use MantisBat\CrmCore\Model;

require dirname(__DIR__) . '/src/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function reject(callable $work, int $status, ?string $code = null): CrmError
{
    try {
        $work();
    } catch (CrmError $error) {
        check($error->status === $status && ($code === null || $code === $error->kind), $error->getMessage());
        return $error;
    }
    throw new RuntimeException("Expected a CRM error with status $status.");
}

function object(array $input): stdClass
{
    return Input::json(json_encode($input, JSON_THROW_ON_ERROR));
}

$db = Database::open(':memory:');
$crm = new Crm($db);
$fixture = Input::json((string) file_get_contents(__DIR__ . '/fixtures/crm.example-data.json'));
$fixtureResult = $crm->import($fixture);
check($fixtureResult === ['ok' => true, 'records' => 6, 'links' => 7], 'Fixture counts');
$before = $crm->export();
reject(fn() => $crm->import($fixture), 409, 'duplicate_id');
check($crm->export() === $before, 'Duplicate import rollback');

$list = fn(string $entity, array $extras = []): array => $crm->read(Crm::group($entity), object([
    'operation' => 'list', 'entity' => $entity,
] + $extras));
$write = fn(string $entity, array $request): array => $crm->write(Crm::group($entity), object(['entity' => $entity] + $request), 'test');
$create = fn(string $entity, array $attributes, array $links = []): array => $write($entity, [
    'operation' => 'create', 'attributes' => $attributes, 'links' => $links,
]);
$link = fn(string $type, string $id, string $direction = 'out'): array => [
    'type' => $type, 'target_id' => $id, 'direction' => $direction,
];

foreach (array_keys(Model::ENTITIES) as $entity) $list($entity);
foreach (['INI-000001', 'OPP-000001'] as $context) {
    $rows = $list('diary_entry', ['context_id' => $context, 'occurred_from' => '2026-11-30T12:00:00Z']);
    check($rows['records'][0]['context_ids'] === ['INI-000001', 'OPP-000001'], 'Diary has multiple context IDs');
}
check($crm->recordById('OPP-000001')['record']['attributes']['estimated_value']['amount_minor'] === 100000, 'Fixture money');
check($list('organization', ['filters' => ['categories' => 'supplier']])['total'] === 1, 'Set member filter');
check($list('organization', ['filters' => ['categories' => 'sup']])['total'] === 0, 'Exact member filter');
check($list('organization', ['search' => 'NORTH'])['total'] === 1, 'Case-insensitive search');

$badImport = object([
    'format' => 'crm-data-v1',
    'records' => [['id' => 'ORG-000111', 'entity' => 'organization', 'attributes' => ['name' => 'Rollback', 'description' => 'Test.']]],
    'links' => [['id' => 'LNK-000111', 'type' => 'affiliation_contact', 'from_id' => 'ORG-000111', 'to_id' => 'CON-000001']],
]);
reject(fn() => $crm->import($badImport), 422);
check($crm->export() === $before, 'Invalid import rolls records and links back');

$organization = ['operation' => 'create', 'attributes' => ['name' => 'Änderung AG', 'description' => 'Test.'], 'request_id' => 'org-2'];
$new = $write('organization', $organization);
check($new['record']['id'] === 'ORG-000002', 'Allocation after import and rollback');
check($new === $write('organization', array_reverse($organization, true)), 'Idempotent replay on reordered JSON');
reject(fn() => $write('organization', ['attributes' => ['name' => 'Different', 'description' => 'Test.']] + $organization), 409, 'request_conflict');
check($list('organization', ['search' => 'änderung'])['total'] === 1, 'Unicode case-insensitive search');
$page = $list('organization', ['limit' => 1, 'offset' => 1, 'updated_since' => '2020-01-01T00:00:00Z']);
check($page['total'] === 2 && $page['records'][0]['id'] === 'ORG-000002', 'Pagination and total');
reject(fn() => $list('organization', ['include_archived' => 1]), 422);
reject(fn() => $list('organization', ['filters' => ['unknown' => 'x']]), 422);
reject(fn() => $list('contact', ['context_id' => 'ORG-000001']), 422);
reject(fn() => $crm->read('people', object(['operation' => 'list', 'entity' => 'transaction'])), 422);
reject(fn() => $create('organization', ['name' => 'Null categories', 'description' => ' ', 'categories' => []]), 422);

$contact = $create('contact', ['name' => 'Second contact', 'description' => 'Test contact.']);
check($contact['record']['id'] === 'CON-000002', 'Contact creation');
$affiliation = ['title' => 'Role', 'role' => 'Advisor', 'description' => 'Test.'];
reject(fn() => $create('affiliation', $affiliation, [$link('affiliation_contact', 'CON-000002')]), 422);
$aff = $create('affiliation', $affiliation, [
    $link('affiliation_contact', 'CON-000002'), $link('affiliation_organization', 'ORG-000002'),
]);
check($aff['record']['id'] === 'AFF-000002' && count($aff['links']) === 2, 'Required connections and atomic ID allocation');
$mutateLink = fn(array $input): array => $crm->write('links', object($input), 'test');
reject(fn() => $mutateLink(['operation' => 'remove', 'id' => $aff['links'][0]['id']]), 422);
reject(fn() => $mutateLink(['operation' => 'create', 'type' => 'affiliation_contact', 'from_id' => 'AFF-000002', 'to_id' => 'CON-000001']), 422);
reject(fn() => $mutateLink(['operation' => true, 'type' => 'affiliation_contact', 'from_id' => 'AFF-000002', 'to_id' => 'CON-000001']), 422);
$in = $crm->read('links', object(['operation' => 'list', 'id' => 'CON-000002', 'direction' => 'in', 'limit' => 1]));
check($in['total'] === 1 && $in['links'][0]['from_id'] === 'AFF-000002', 'Link direction');
$opp = $create('opportunity', [
    'title' => 'New opportunity', 'description' => 'Only estimated.',
    'kind' => 'sale', 'status' => 'qualified', 'estimated_value' => ['amount_minor' => 350000, 'currency' => 'EUR'],
], [$link('opportunity_party', 'ORG-000002'), $link('initiative_context', 'INI-000001', 'in')]);
check(count($opp['links']) === 2 && $opp['links'][1]['from_id'] === 'INI-000001', 'Inbound link during create');
reject(fn() => $create('transaction', [
    'title' => 'Invalid', 'description' => 'Noninteger.', 'kind' => 'payment', 'status' => 'agreed',
    'agreed_amount' => ['amount_minor' => 10.1, 'currency' => 'EUR'],
]), 422);
reject(fn() => $create('transaction', [
    'title' => 'Invalid', 'description' => 'Wrong currency.', 'kind' => 'payment', 'status' => 'agreed',
    'agreed_amount' => ['amount_minor' => 10, 'currency' => 'XYZ'],
]), 422);
$trx = $create('transaction', [
    'title' => 'Partial payment', 'description' => 'Test verified receipt.', 'kind' => 'payment', 'status' => 'partial',
    'agreed_amount' => ['amount_minor' => 9007199254740993, 'currency' => 'EUR'],
    'received_amount' => ['amount_minor' => 60000, 'currency' => 'EUR'],
], [$link('transaction_context', $opp['record']['id'])]);
check($trx['record']['attributes']['agreed_amount']['amount_minor'] === 9007199254740993, 'Exact integer money');
check($trx['record']['attributes']['received_amount']['amount_minor'] === 60000, 'Separate verified receipt');

$update = ['operation' => 'update', 'id' => 'ORG-000002', 'version' => 1, 'attributes' => ['country' => 'DE']];
check($write('organization', $update)['record']['version'] === 2, 'Update increments version');
$conflict = reject(fn() => $write('organization', $update), 409, 'version_conflict');
check($conflict->details['current_version'] === 2, 'Version conflict returns current version');

$diary = ['title' => 'Clarified', 'description' => 'Clarifies the original.', 'occurred_at' => '2026-12-01T12:00:00Z', 'entry_type' => 'correction', 'importance' => 'normal'];
$contexts = [$link('diary_context', 'INI-000001'), $link('diary_context', 'OPP-000001')];
$previous = $link('diary_supersedes', 'DIA-000001');
reject(fn() => $create('diary_entry', $diary, [$contexts[0], $previous]), 422);
reject(fn() => $create('diary_entry', $diary, $contexts), 422);
reject(fn() => $create('diary_entry', ['occurred_at' => '2026-02-29T12:00:00Z'] + $diary, [...$contexts, $previous]), 422);
$newDiary = $create('diary_entry', $diary, [...$contexts, $previous]);
check($newDiary['record']['supersedes_id'] === 'DIA-000001', 'Linked correction');
check($crm->recordById('DIA-000001')['record']['superseded_by_ids'] === ['DIA-000002'], 'Original entry links back');
$early = $create('diary_entry', ['occurred_at' => '2026-11-01T12:00:00Z', 'entry_type' => 'event'] + $diary, $contexts);
check(array_column($list('diary_entry', ['context_id' => 'OPP-000001'])['records'], 'id') === [
    $early['record']['id'], 'DIA-000001', 'DIA-000002',
], 'Chronological diary ordering independent of ID');
check($list('diary_entry', ['context_id' => 'INI-000001', 'occurred_to' => '2026-12-01T12:00:00Z', 'entry_type' => 'correction', 'importance' => 'normal'])['total'] === 1, 'Diary filters');
reject(fn() => $write('diary_entry', ['operation' => 'archive', 'id' => 'DIA-000001', 'version' => 1]), 422);
reject(fn() => $mutateLink(['operation' => 'remove', 'id' => 'LNK-000006']), 422);
reject(fn() => $mutateLink(['operation' => 'create', 'type' => 'diary_context', 'from_id' => 'DIA-000001', 'to_id' => 'ORG-000001']), 422);
$tag = $create('tag', ['name' => 'Reviewed', 'description' => 'Test tag.']);
$attachment = $mutateLink(['operation' => 'create', 'type' => 'tagged_record', 'from_id' => $tag['record']['id'], 'to_id' => 'DIA-000001']);
$mutateLink(['operation' => 'remove', 'id' => $attachment['link']['id']]);
reject(fn() => $crm->import(object(['format' => 'crm-data-v1', 'records' => [], 'links' => [$attachment['link']]])), 409);

$archive = $write('organization', ['operation' => 'archive', 'id' => 'ORG-000002', 'version' => 2]);
check($archive['record']['archived_at'] !== null && count($archive['links']) === 2, 'Archive preserves link history');
check($list('organization')['total'] === 1 && $list('organization', ['include_archived' => true])['total'] === 2, 'Archived list switch');
reject(fn() => $mutateLink(['operation' => 'create', 'type' => 'initiative_context', 'from_id' => 'INI-000001', 'to_id' => 'ORG-000002']), 422);
$export = $crm->export();
$restored = new Crm(Database::open(':memory:'));
$restored->import(object($export));
check($restored->export() === $export, 'Round-trip import preserves IDs and metadata, including archived links');
check((int) $db->query('SELECT count(*) FROM requests')->fetchColumn() === 1, 'Retries stored once');
check((int) $db->query("SELECT count(*) FROM audit WHERE subject_id = 'ORG-000002'")->fetchColumn() === 3, 'One audit per committed mutation');

$cycle = $restored->export();
foreach (['DIA-000002', $early['record']['id']] as $id) {
    foreach ($cycle['records'] as &$row) {
        if ($row['id'] === $id) $row['attributes']['entry_type'] = 'correction';
    }
    unset($row);
}
foreach ($cycle['links'] as &$row) {
    if ($row['type'] === 'diary_supersedes') $row['to_id'] = $early['record']['id'];
}
unset($row);
$cycle['links'][] = ['id' => 'LNK-000999', 'type' => 'diary_supersedes', 'from_id' => $early['record']['id'], 'to_id' => 'DIA-000002'];
$empty = new Crm(Database::open(':memory:'));
reject(fn() => $empty->import(object($cycle)), 422);
check($empty->export()['records'] === [], 'Cyclic history import rolls back');

$manyContexts = [];
for ($i = 1; $i <= 100; $i++) {
    $context = $create('initiative', ['title' => "Context $i", 'description' => 'Test.', 'kind' => 'project', 'status' => 'active']);
    $manyContexts[] = $link('diary_context', $context['record']['id']);
}
$original = $create('diary_entry', ['entry_type' => 'event'] + $diary, $manyContexts);
$corrected = $create('diary_entry', $diary, [...$manyContexts, $link('diary_supersedes', $original['record']['id'])]);
check($original['record']['context_ids'] === $corrected['record']['context_ids'], 'Correction retains all 100 contexts');
check($corrected['record']['supersedes_id'] === $original['record']['id'], 'Large correction retains predecessor');

$readUnified = $crm->read('crm', object(['operation' => 'list', 'entity' => 'initiative']));
check($readUnified['total'] >= 1, 'Unified read dispatch');
check($crm->read('crm', object(['operation' => 'describe', 'entity' => 'opportunity']))['definition']['fields']['status']['type'] === 'enum', 'Describe fixed fields');
check($crm->read('crm', object(['operation' => 'list', 'entity' => 'link', 'id' => 'INI-000001']))['total'] >= 1, 'Unified link read');
$unified = $crm->write('crm', object(['operation' => 'create', 'entity' => 'tag', 'attributes' => ['name' => 'Unified', 'description' => 'Test.']]), 'test');
check($unified['record']['entity'] === 'tag', 'Unified write dispatch');
$linked = $crm->write('crm', object(['operation' => 'create', 'entity' => 'link', 'type' => 'tagged_record', 'from_id' => $unified['record']['id'], 'to_id' => 'INI-000001']), 'test');
check($linked['link']['type'] === 'tagged_record', 'Unified link write');

$project = $create('initiative', [
    'title' => 'Indirect supplier project', 'description' => 'Parties are linked through the opportunity.',
    'kind' => 'project', 'status' => 'active',
])['record']['id'];
$relationship = $create('relationship', [
    'title' => 'Supplier relationship', 'description' => 'Introduces the supplier and contact.', 'kind' => 'supplier',
], [$link('relationship_participant', 'ORG-000001'), $link('relationship_participant', 'CON-000001')])['record']['id'];
$create('opportunity', [
    'title' => 'Indirect supplier agreement', 'description' => 'A possible agreement.',
    'kind' => 'supply', 'status' => 'identified',
], [$link('opportunity_party', $relationship), $link('initiative_context', $project, 'in')]);
$projectOverview = $crm->overview('crm_project_overview', $project);
check($projectOverview['related']->organization[0]['id'] === 'ORG-000001'
    && $projectOverview['related']->contact[0]['id'] === 'CON-000001'
    && $projectOverview['related']->affiliation[0]['attributes']['role'] === 'Commercial lead'
    && count(array_filter($projectOverview['links'], fn(array $item): bool => $item['type'] === 'relationship_participant')) === 2
    && !$projectOverview['related_truncated'], 'Project overview follows opportunity relationships to participants and affiliations');

$contactContext = $link('diary_context', 'CON-000001');
$contactEntry = $create('diary_entry', ['entry_type' => 'event', 'occurred_at' => '2026-11-30T12:00:00Z'] + $diary, [$contactContext])['record']['id'];
$contactCorrection = $create('diary_entry', $diary, [$contactContext, $link('diary_supersedes', $contactEntry)])['record']['id'];
$contactDiary = $crm->overview('crm_contact_overview', 'CON-000001')['diary'];
check(array_column($contactDiary['entries'], 'id') === [$contactEntry, $contactCorrection]
    && $contactDiary['total'] === 2 && !$contactDiary['has_more']
    && $contactDiary['entries'][0]['links'][0]['type'] === 'diary_context'
    && $contactDiary['entries'][0]['superseded_by_ids'] === [$contactCorrection]
    && $contactDiary['entries'][1]['supersedes_id'] === $contactEntry,
    'Contact overview includes directly linked diary entries and correction references');

// The first 100 links must never hide an email recipient, even when discovered through an activity.
$crm = new Crm(Database::open(':memory:'));
$crm->import($fixture);
$createRecord = static function (string $entity, array $attributes, array $links = []) use ($crm): string {
    $request = object(['operation' => 'create', 'entity' => $entity, 'attributes' => $attributes, 'links' => $links]);
    return $crm->write('crm', $request, 'test')['record']['id'];
};
$follow = static fn(array $call): array => $crm->overview($call['preset'], $call['vars']['crm_subject'], true);
$emptyProject = $createRecord('initiative', ['title' => 'Diary only', 'description' => 'Test.', 'kind' => 'project', 'status' => 'active']);
$emptyBrief = $crm->overview('crm_project_overview', $emptyProject, true);
check($emptyBrief['overview_complete'] && !$emptyBrief['more_details_available'], 'Empty overview needs no additional pages');
for ($i = 0; $i < 6; $i++) {
    $createRecord('diary_entry', ['entry_type' => 'event'] + $diary, [$link('diary_context', $emptyProject)]);
}
$historyBrief = $crm->overview('crm_project_overview', $emptyProject, true);
check($historyBrief['more_details_available'] && count($follow($historyBrief['diary']['next'])['diary']['entries']) === 1,
    'Diary alone can offer older history');
$recipient = $createRecord('contact', ['name' => 'Late contact', 'description' => 'Test.', 'email' => 'late@example.invalid']);
$activities = [];
for ($i = 1; $i <= 106; $i++) {
    $activities[] = $createRecord('interaction', [
        'title' => "Email $i", 'description' => str_repeat('Outreach. ', 30), 'channel' => 'email',
        'direction' => 'outbound', 'status' => 'completed', 'occurred_at' => '2026-12-21T14:00:00Z',
    ], [$link('interaction_context', 'INI-000001'), $link('interaction_participant', $i === 106 ? $recipient : 'CON-000001')]);
    $createRecord('diary_entry', ['entry_type' => 'event'] + $diary, [$contactContext, $contexts[0]]);
}
$brief = $crm->overview('crm_project_overview', 'Example supplier', true);
check($brief['counts']->interaction === 106 && $brief['overview_complete'] && $brief['more_details_available']
    && $brief['sections']->interactions['shown'] === 5 && $brief['sections']->interactions['total'] === 106
    && $brief['related']->interaction[0]['description_is_excerpt']
    && !array_key_exists('related_truncated', $brief)
    && $brief['related']->interaction[0]['id'] === end($activities)
    && in_array($recipient, array_column($brief['related']->contact, 'id'), true),
    'Newest activity and its participant appear in the first briefing beyond 100 links');
$full = $crm->overview('crm_project_overview', 'INI-000001/' . end($activities), true);
check(strlen($full['related']->interaction[0]['attributes']['description']) === 300
    && !isset($full['initiative']['attributes']['description']), 'Single detail restores complete prose without repeating project text');
reject(fn() => $crm->overview('crm_project_overview', 'INI-000001/interactions/ORG-000001', true), 422);
reject(fn() => $crm->overview('crm_project_overview', 'INI-000001/ORG-999999', true), 422);
$call = $brief['sections']->interactions['detail'];
$seen = [];
while ($call !== null) {
    $page = $follow($call);
    check(!isset($page['related_truncated']) && !isset($page['overview_complete']) && $page['total'] === 106, 'Detail pages report their section total');
    array_push($seen, ...array_column($page['related']->interaction, 'id'));
    check(count($seen) <= 106, 'Activity pagination advances');
    $call = $page['next'];
}
check($seen === array_reverse($activities), 'All interaction pages resolve ties deterministically');
$contactBrief = $crm->overview('crm_contact_overview', 'CONTACT@example.invalid', true);
check($contactBrief['contact']['id'] === 'CON-000001', 'Resolve an email recipient without a contact ID');
foreach ([$brief, $contactBrief] as $overview) {
    $history = $overview['diary'];
    $expected = $history['total'];
    $ids = array_column($history['entries'], 'id');
    check($overview['overview_complete'] && $overview['more_details_available']
        && !array_key_exists('has_more', $history), 'Older diary pages are optional navigation');
    while (isset($history['next'])) {
        $history = $follow($history['next'])['diary'];
        $ids = [...array_column($history['entries'], 'id'), ...$ids];
        check(count($ids) <= $expected, 'Diary pagination advances');
    }
    check($expected > 100 && count(array_unique($ids)) === $expected, 'Every dated entry reachable across diary pages');
}

echo "CRM records, transactional import/export, links, diary, version and retry tests passed.\n";
