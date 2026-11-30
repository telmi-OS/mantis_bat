<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

/** Fixed table, field, and link allowlists. Schema changes require a SQL migration. */
final class Model
{
    // Field definitions: type, required, searchable, enum values when applicable.
    public const ENTITIES = [
        'organization' => ['ORG', [
            'name' => ['string', true, true],
            'description' => ['text', true, true],
            'country' => ['string', false, true],
            'website' => ['uri', false, false],
            'categories' => ['string_set', false, true],
            'status' => ['enum', false, true, ['identified', 'active', 'inactive', 'on_hold']],
            'external_reference' => ['string', false, true],
            'market' => ['string', false, true],
            'priority' => ['string', false, true],
            'qualification' => ['text', false, true],
        ]],
        'contact' => ['CON', [
            'name' => ['string', true, true],
            'description' => ['text', true, true],
            'email' => ['string', false, true],
            'phone' => ['string', false, false],
            'preferred_channel' => ['string', false, false],
            'contact_url' => ['uri', false, false],
            'location' => ['string', false, true],
            'verified_at' => ['datetime', false, false],
            'introduction_route' => ['text', false, true],
        ]],
        'affiliation' => ['AFF', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'role' => ['string', true, true],
            'start_date' => ['date', false, false],
            'end_date' => ['date', false, false],
            'status' => ['enum', false, true, ['current', 'former', 'unverified']],
        ]],
        'relationship' => ['REL', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'kind' => ['string', true, true],
            'status' => ['enum', false, true, ['identified', 'active', 'on_hold', 'ended']],
            'since' => ['date', false, false],
        ]],
        'interaction' => ['INT', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'channel' => ['enum', true, true, ['email', 'call', 'meeting', 'message', 'other']],
            'direction' => ['enum', false, true, ['inbound', 'outbound', 'mutual']],
            'status' => ['enum', true, true, ['planned', 'completed', 'cancelled']],
            'occurred_at' => ['datetime', false, false],
            'outcome' => ['text', false, false],
            'external_reference' => ['string', false, true],
        ]],
        'opportunity' => ['OPP', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'kind' => ['string', true, true],
            'status' => ['enum', true, true, ['identified', 'eligibility_confirmed', 'contacted', 'responded', 'meeting', 'qualified', 'proposal', 'diligence', 'negotiation', 'terms', 'signed', 'won', 'lost', 'declined', 'on_hold']],
            'estimated_value' => ['money', false, false],
            'expected_close' => ['date', false, false],
            'external_board_reference' => ['string', false, false],
            'decision_date' => ['date', false, false],
            'decision_owner' => ['string', false, true],
            'priority' => ['string', false, true],
            'qualification' => ['text', false, true],
        ]],
        'transaction' => ['TRX', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'kind' => ['string', true, true],
            'status' => ['enum', true, true, ['expected', 'agreed', 'partial', 'settled', 'cancelled']],
            'agreed_amount' => ['money', false, false],
            'received_amount' => ['money', false, false],
            'direction' => ['enum', false, true, ['incoming', 'outgoing', 'noncash']],
            'occurred_at' => ['datetime', false, false],
            'external_reference' => ['string', false, true],
        ]],
        'initiative' => ['INI', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'kind' => ['string', true, true],
            'status' => ['enum', true, true, ['planned', 'active', 'on_hold', 'completed', 'cancelled']],
            'objectives' => ['text', false, false],
            'start_date' => ['date', false, false],
            'end_date' => ['date', false, false],
            'external_board_reference' => ['string', false, false],
        ]],
        'diary_entry' => ['DIA', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'entry_type' => ['enum', true, true, ['event', 'decision', 'observation', 'milestone', 'correction', 'update']],
            'importance' => ['enum', false, true, ['low', 'normal', 'high']],
            'occurred_at' => ['datetime', true, false],
            'author_label' => ['string', false, false],
            'external_reference' => ['string', false, false],
        ]],
        'note' => ['NOT', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'kind' => ['string', false, false],
        ]],
        'evidence' => ['EVD', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'source_type' => ['string', true, true],
            'source_url' => ['uri', false, false],
            'external_reference' => ['string', false, false],
            'verified_at' => ['datetime', false, false],
            'verification_status' => ['enum', true, true, ['unverified', 'verified', 'stale', 'contradicted']],
        ]],
        'disclosure' => ['DIS', [
            'title' => ['string', true, true],
            'description' => ['text', true, true],
            'asset_reference' => ['string', true, true],
            'status' => ['enum', true, true, ['planned', 'shared', 'revoked']],
            'shared_at' => ['datetime', false, false],
            'expires_at' => ['datetime', false, false],
            'scope' => ['text', false, false],
            'level' => ['string', false, true],
        ]],
        'tag' => ['TAG', [
            'name' => ['string', true, true],
            'description' => ['text', true, true],
            'category' => ['string', false, true],
        ]],
    ];

    // Link definitions: source entity, allowed target entities, minimum, maximum.
    public const RELATIONS = [
        'affiliation_contact' => ['affiliation', ['contact'], 1, 1],
        'affiliation_organization' => ['affiliation', ['organization'], 1, 1],
        'relationship_participant' => ['relationship', ['organization', 'contact'], 2, null],
        'interaction_participant' => ['interaction', ['contact', 'organization'], 1, null],
        'interaction_context' => ['interaction', ['initiative', 'opportunity', 'relationship'], 0, null],
        'opportunity_party' => ['opportunity', ['organization', 'contact', 'relationship'], 0, null],
        'initiative_context' => ['initiative', ['organization', 'contact', 'relationship', 'opportunity'], 0, null],
        'transaction_context' => ['transaction', ['opportunity', 'initiative', 'relationship', 'organization', 'contact'], 1, null],
        'diary_context' => ['diary_entry', ['organization', 'contact', 'affiliation', 'relationship', 'interaction', 'opportunity', 'transaction', 'initiative', 'disclosure'], 1, null],
        'diary_supersedes' => ['diary_entry', ['diary_entry'], 0, 1],
        'note_context' => ['note', ['organization', 'contact', 'affiliation', 'relationship', 'interaction', 'opportunity', 'transaction', 'initiative', 'disclosure', 'diary_entry'], 1, null],
        'evidence_supports' => ['evidence', ['organization', 'contact', 'affiliation', 'relationship', 'interaction', 'opportunity', 'transaction', 'initiative', 'disclosure', 'diary_entry', 'note'], 0, null],
        'disclosure_recipient' => ['disclosure', ['organization', 'contact'], 1, null],
        'disclosure_context' => ['disclosure', ['initiative', 'opportunity', 'relationship', 'interaction'], 0, null],
        'tagged_record' => ['tag', ['organization', 'contact', 'affiliation', 'relationship', 'interaction', 'opportunity', 'transaction', 'initiative', 'disclosure', 'diary_entry', 'note', 'evidence'], 0, null],
    ];

    public const GROUPS = [
        'people' => ['organization', 'contact', 'affiliation'],
        'business' => ['relationship', 'opportunity'],
        'transactions' => ['transaction'],
        'history' => ['interaction', 'disclosure'],
        'diary' => ['initiative', 'diary_entry'],
        'context' => ['note', 'evidence', 'tag'],
    ];
}
