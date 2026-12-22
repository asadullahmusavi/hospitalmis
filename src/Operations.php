<?php
declare(strict_types=1);

final class Operations
{
    public function __construct(private readonly Clinic $clinic) {}

    public function handle(string $task,array $data,int $actor): ?array
    {
        $input=new Input($data);
        $stock=$this->clinic->inventory;
        switch ($task) {
            case 'supplier':
                $this->clinic->purchasing->saveSupplier($input);
                return ['/?p=purchases&view=suppliers','Supplier saved.'];
            case 'purchase':
                $id=$this->clinic->purchasing->receive($input,is_array($data['rows']??null)?$data['rows']:[],$actor);
                return ['/?p=purchases',"Purchase #$id received into inventory."];
            case 'settle':
                $this->clinic->purchasing->settle($input,$actor);
                return ['/?p=purchases','Supplier payment posted to expenses.'];
            case 'refund':
                $id=$this->clinic->returns->refund($input,$actor);
                return ['/?p=pos&view=returns',"Return #$id recorded."];
            case 'terms':
            case 'payroll-pay':
                if ($task==='terms') $this->clinic->payroll->configure($input,$actor);
                else $this->clinic->payroll->pay($input,$actor);
                return ['/?p=payroll&month='.$input->text('month'),$task==='terms'?'Monthly terms saved.':'Payment recorded in expenses.'];
            case 'samples':
                $stock->examples($actor);
                return ['/?p=inventory','16 fictional sample items added.'];
            case 'item':
                $stock->add($input);
                return ['/?p=inventory','Item created. Receive its first batch below.'];
            case 'receive':
                $stock->receive($input,$actor);
                return ['/?p=inventory&view=lots','Stock received.'];
            case 'issue':
                $stock->issue($input,$actor);
                return ['/?p=inventory&view=lots','Stock removal recorded.'];
            case 'sale':
                $id=$stock->sell($input,is_array($data['cart']??null)?$data['cart']:[],$actor);
                return ['/?p=pos&view=history&receipt='.$id,"Sale #$id recorded."];
        }
        return null;
    }
}
