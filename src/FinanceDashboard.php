<?php
declare(strict_types=1);

/** Transforms reconciled totals into visual series. No financial arithmetic in JavaScript. */
final class FinanceDashboard
{
    private const COLORS=['#4261e8','#0fa895','#9367da','#f2a143','#497fa4','#be527c'];

    public static function share(array $values): array
    {
        arsort($values);
        $total=array_sum($values);
        $groups=[];
        $arcs=[];
        $cursor=0;
        $index=0;
        foreach ($values as $label=>$amount) {
            if (!$amount) continue;
            $color=self::COLORS[$index++%count(self::COLORS)];
            $next=$cursor+100*$amount/$total;
            $arcs[]="$color $cursor% $next%";
            $groups[]=['label'=>$label,'value'=>$amount,'color'=>$color,'percent'=>round($next-$cursor,1)];
            $cursor=$next;
        }
        return ['arcs'=>implode(',',$arcs)?:'#e5ebf5 0% 100%','groups'=>$groups];
    }

    public static function cumulative(array $series): array
    {
        $points=[0];
        foreach ($series as $row) $points[]=end($points)+$row['received']-$row['spent'];
        $low=min($points);
        $range=max(1,max($points)-$low);
        $coordinates=[];
        foreach ($points as $i=>$amount) {
            $coordinates[]=round(300*$i/max(1,count($series)),2).','.round(54-50*($amount-$low)/$range,2);
        }
        return ['line'=>implode(' ',$coordinates),'zero'=>round(54+50*$low/$range,2),'end'=>end($points)];
    }
}
