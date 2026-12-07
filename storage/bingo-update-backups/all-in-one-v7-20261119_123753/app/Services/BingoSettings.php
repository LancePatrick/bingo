<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use DomainException;
final class BingoSettings {
    public const DEFAULTS = [
        'card_price_cents'=>100,
        'betting_seconds'=>60,
        'draw_seconds'=>5,
        'prize_pool_bp'=>7000,
        'commission_pool_bp'=>350,
        'side_pool_bp'=>5000,
        'side_price_cents'=>100,
        'next_pattern'=>'rotate',
    ];
    public const PATTERNS = ['corners','line','x','checkered','plus','blackout'];
    public function get(string $key): int|string {
        if (!array_key_exists($key,self::DEFAULTS)) throw new DomainException('Unknown setting');
        $value=DB::table('bingo_settings')->where('key',$key)->value('value');
        return is_int(self::DEFAULTS[$key])?(int)($value??self::DEFAULTS[$key]):(string)($value??self::DEFAULTS[$key]);
    }
    public function all(): array {
        $values=self::DEFAULTS;
        $rows=DB::table('bingo_settings')->pluck('value','key');
        foreach($rows as $key=>$value) if(array_key_exists($key,$values))$values[$key]=is_int($values[$key])?(int)$value:(string)$value;
        return $values;
    }
    public function save(array $values, int $actor): void {
        $current=array_merge($this->all(),$values);
        if($current['prize_pool_bp']+$current['commission_pool_bp']>10000)throw new DomainException('Prize pool and commission pool exceed total stake');
        DB::transaction(function()use($values,$actor){
            foreach($values as $key=>$value){
                if(!array_key_exists($key,self::DEFAULTS))throw new DomainException('Unknown setting');
                DB::table('bingo_settings')->updateOrInsert(['key'=>$key],['value'=>(string)$value,'updated_at'=>now(),'created_at'=>now()]);
            }
            DB::table('audit_events')->insert(['actor_id'=>$actor,'action'=>'bingo_settings_updated','details'=>json_encode($values),'created_at'=>now(),'updated_at'=>now()]);
        },3);
    }
    public function roundPattern(int $roundId):string {
        $chosen=(string)$this->get('next_pattern');
        return in_array($chosen,self::PATTERNS,true)?$chosen:self::PATTERNS[($roundId-1)%count(self::PATTERNS)];
    }
}
