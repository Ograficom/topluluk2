<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('custom_reactions', function (Blueprint $table) {
            $table->string('legacy_emoji',32)->nullable()->unique();
            $table->boolean('is_dislike')->default(false);
        });
        $json = DB::table('reaction_picker_settings')->where('id',1)->value('groups');
        $rows = $json === null ? collect(config('redesign.reactions.groups',[]))->map(fn($items,$name)=>['name'=>$name,'enabled'=>true,'icon'=>$items[0],'emojis'=>implode(' ',$items)])->values()->all() : json_decode($json,true,512,JSON_THROW_ON_ERROR);
        $all = DB::table('custom_reactions')->orderBy('sort_order')->orderBy('id')->get();
        $seen = [];
        $now = now();
        foreach ($rows as &$row) {
            $tokens = preg_split('/\s+/u',trim($row['emojis'] ?? ''),-1,PREG_SPLIT_NO_EMPTY) ?: [];
            $ids = [];
            foreach ($tokens as $token) {
                if (str_starts_with($token,'r:')) {
                    $id = (int) substr($token,2);
                    if ($all->contains('id',$id)) $ids[]=$id;
                    continue;
                }
                if (!isset($seen[$token])) {
                    $seen[$token]=DB::table('custom_reactions')->insertGetId(['name'=>$token,'pack'=>$row['name'],'symbol'=>$token,'legacy_emoji'=>$token,'is_pro'=>false,'is_active'=>true,'is_dislike'=>in_array($token,config('redesign.reactions.dislike',[]),true),'sort_order'=>count($ids)+1,'created_at'=>$now,'updated_at'=>$now]);
                }
                $ids[]=$seen[$token];
            }
            foreach ($all as $item) {
                if (mb_strtolower(trim($item->pack),'UTF-8') === mb_strtolower(trim($row['name']),'UTF-8') && !in_array($item->id,$ids)) $ids[]=$item->id;
            }
            $row['emojis']=implode(' ',array_map(fn($id)=>'r:'.$id,array_unique($ids)));
        }
        unset($row);
        foreach ($all as $item) {
            $exists=false;
            foreach ($rows as $row) if (mb_strtolower(trim($row['name']),'UTF-8')===mb_strtolower(trim($item->pack),'UTF-8')) $exists=true;
            if (!$exists) {
                $ids=$all->filter(fn($r)=>$r->pack===$item->pack)->pluck('id')->all();
                $rows[]=['name'=>$item->pack,'icon'=>'','enabled'=>true,'emojis'=>implode(' ',array_map(fn($id)=>'r:'.$id,$ids))];
            }
        }
        foreach ($rows as $row) {
            foreach (explode(' ',$row['emojis']) as $i=>$token) {
                $id=(int)substr($token,2);
                DB::table('custom_reactions')->where('id',$id)->where('pack',$row['name'])->update(['sort_order'=>$i+1]);
            }
        }
        DB::table('reaction_picker_settings')->updateOrInsert(['id'=>1],['groups'=>json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
    }
    public function down(): void {
        // Preserve IDs and historical reactions; this data migration is intentionally irreversible.
        throw new \RuntimeException('Tepki ID aktarımı geri alınamaz.');
    }
};
