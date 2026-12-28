<?php
declare(strict_types=1);
namespace MantisKids;
use RuntimeException;

trait ContactRequests {
    private function requestProfile(array $p):array {
        self::id((string)($p['id']??''));self::key((string)($p['box_public_key']??''),32);self::key((string)($p['sign_public_key']??''),32);
        $name=$p['display_name']??null;if(!is_string($name)||trim($name)===''||mb_strlen($name)>40)throw new RuntimeException('Invalid contact display name.');
        return ['id'=>$p['id'],'display_name'=>$name,'box_public_key'=>$p['box_public_key'],'sign_public_key'=>$p['sign_public_key']];
    }
    public function requestContact(int $parent,string $child,string $peer):string {
        $peer=self::id(trim($peer));$own=$this->owned($parent,$child);
        if($peer===$child)throw new RuntimeException('Choose another child.');
        if(empty($own['device_hash']))throw new RuntimeException('Set up the device first.');
        $this->limit('contact-request:'.$parent,40,86400);
        $instance=explode('-',$peer)[0];$local=$instance===$this->config['instance_id'];
        if($local){$other=$this->q('SELECT * FROM children WHERE id=?',[$peer])->fetch();if(!$other||empty($other['device_hash']))throw new RuntimeException('Child is unavailable or has not set up a device.');if((int)$other['parent_id']===$parent){$this->pairChildren($parent,$child,$peer);return 'connected';}}
        elseif(($this->config['mode']??'')==='standalone')throw new RuntimeException('Federation is unavailable in standalone mode.');
        $id=bin2hex(random_bytes(16));$expires=time()+604800;$profile=$this->profile($own);
        $this->transaction(function()use($id,$child,$peer,$instance,$local,$expires,$profile){
            $this->q('INSERT INTO contact_requests(id,direction,owner,peer,profile,status,expires) VALUES(?,?,?,?,?,?,?)',[$id,'out',$child,$peer,'','pending',$expires]);
            if($local)$this->q('INSERT INTO contact_requests(id,direction,owner,peer,profile,status,expires) VALUES(?,?,?,?,?,?,?)',[$id,'in',$peer,$child,json_encode($profile,JSON_THROW_ON_ERROR),'pending',$expires]);
            else $this->queueEvent($instance,['type'=>'contact_request','request_id'=>$id,'to'=>$peer,'child'=>$profile,'expires'=>$expires]);
        });
        return 'pending';
    }
    public function approveContactRequest(int $parent,string $id):void {
        $this->transaction(function()use($parent,$id){$r=$this->q('SELECT * FROM contact_requests WHERE id=? AND direction=? AND status=? AND expires>?',[$id,'in','pending',time()])->fetch();if(!$r)throw new RuntimeException('Request expired or unavailable.');
            $child=$this->owned($parent,$r['owner']);if(empty($child['device_hash']))throw new RuntimeException('Set up the device first.');$profile=$this->requestProfile(json_decode($r['profile'],true,16,JSON_THROW_ON_ERROR));
            if($profile['id']!==$r['peer'])throw new RuntimeException('Invalid request.');
            $this->pair($r['owner'],$profile);$this->q('UPDATE contact_requests SET status=? WHERE id=? AND direction=?',['approved',$id,'in']);$instance=explode('-',$r['peer'])[0];
            if($instance===$this->config['instance_id']){$out=$this->q('SELECT * FROM contact_requests WHERE id=? AND direction=? AND status=?',[$id,'out','pending'])->fetch();if(!$out||$out['owner']!==$r['peer']||$out['peer']!==$r['owner'])throw new RuntimeException('Request unavailable.');$this->pair($r['peer'],$this->profile($child));$this->q('UPDATE contact_requests SET status=? WHERE id=? AND direction=?',['approved',$id,'out']);}
            else $this->queueEvent($instance,['type'=>'contact_approved','request_id'=>$id,'to'=>$r['peer'],'child'=>$this->profile($child)]);
        });
    }
    public function declineContactRequest(int $parent,string $id):void {
        $this->transaction(function()use($parent,$id){$r=$this->q('SELECT * FROM contact_requests WHERE id=? AND direction=? AND status=? AND expires>?',[$id,'in','pending',time()])->fetch();if(!$r)throw new RuntimeException('Request expired or unavailable.');$this->owned($parent,$r['owner']);$this->q('UPDATE contact_requests SET status=? WHERE id=? AND direction=?',['declined',$id,'in']);$instance=explode('-',$r['peer'])[0];if($instance===$this->config['instance_id'])$this->q('UPDATE contact_requests SET status=? WHERE id=? AND direction=?',['declined',$id,'out']);else $this->queueEvent($instance,['type'=>'contact_declined','request_id'=>$id,'to'=>$r['peer'],'from'=>$r['owner']]);});
    }
    private function receiveContactRequest(string $instance,array $p):array {
        $id=(string)($p['request_id']??'');if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new RuntimeException('Invalid request ID.');
        if(($p['type']??'')==='contact_declined'){$from=self::id((string)($p['from']??''));$to=self::id((string)($p['to']??''));if(explode('-',$from)[0]!==$instance||explode('-',$to)[0]!==$this->config['instance_id'])throw new RuntimeException('Invalid request route.');return $this->transaction(function()use($id,$to,$from){$r=$this->q('SELECT * FROM contact_requests WHERE id=? AND direction=?',[$id,'out'])->fetch();if(!$r||$r['owner']!==$to||$r['peer']!==$from)throw new RuntimeException('Request unavailable.');if($r['status']==='pending')$this->q('UPDATE contact_requests SET status=? WHERE id=? AND direction=?',['declined',$id,'out']);return ['ok'=>true];});}
        $profile=$this->requestProfile(is_array($p['child']??null)?$p['child']:[]);$to=self::id((string)($p['to']??''));
        if(explode('-',$profile['id'])[0]!==$instance||explode('-',$to)[0]!==$this->config['instance_id'])throw new RuntimeException('Invalid request route.');
        if(($p['type']??'')==='contact_request'){
            $expires=$p['expires']??null;if(!is_int($expires)||$expires<=time()||$expires>time()+604800)throw new RuntimeException('Invalid request expiration.');
            return $this->transaction(function()use($id,$to,$profile,$expires){$child=$this->q('SELECT device_hash FROM children WHERE id=?',[$to])->fetch();if(!$child||empty($child['device_hash']))throw new RuntimeException('Child unavailable.');$old=$this->q('SELECT * FROM contact_requests WHERE id=? AND direction=?',[$id,'in'])->fetch();if($old){if($old['owner']!==$to||$old['peer']!==$profile['id']||$old['profile']!==json_encode($profile,JSON_THROW_ON_ERROR))throw new RuntimeException('Request conflict.');return ['ok'=>true];}$this->q('INSERT INTO contact_requests VALUES(?,?,?,?,?,?,?)',[$id,'in',$to,$profile['id'],json_encode($profile,JSON_THROW_ON_ERROR),'pending',$expires]);return ['ok'=>true];});
        }
        return $this->transaction(function()use($id,$to,$profile){$r=$this->q('SELECT * FROM contact_requests WHERE id=? AND direction=?',[$id,'out'])->fetch();if(!$r||$r['owner']!==$to||$r['peer']!==$profile['id']||!in_array($r['status'],['pending','approved'],true)||$r['expires']<time())throw new RuntimeException('Request unavailable.');if($r['status']==='approved'){ $this->contact($to,$profile['id']); return ['ok'=>true]; }$this->pair($to,$profile);$this->q('UPDATE contact_requests SET status=? WHERE id=? AND direction=?',['approved',$id,'out']);return ['ok'=>true];});
    }
}
