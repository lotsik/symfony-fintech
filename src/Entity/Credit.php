<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CreditStatus;
use App\Enum\PaymentMethod;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;
use Doctrine\ORM\Mapping\UniqueConstraint;

#[Entity]
#[Table(name: 'credits')]
#[UniqueConstraint(
    name: 'uniq_credits_active_client',
    columns: ['client_id'],
    options: ['where' => "status IN ('created', 'pending')"],
)]
class Credit
{
    #[Id]
    #[GeneratedValue]
    #[Column]
    private int $id;

    #[Column]
    private int $clientId;

    #[Column]
    private CreditStatus $status;

    #[Column]
    private int $amount;

    #[Column]
    private int $duration;

    #[Column]
    private PaymentMethod $paymentMethod;

    public function __construct(
        int $clientId,
        CreditStatus $status,
        int $duration,
        int $amount,
        PaymentMethod $paymentMethod,
    ) {
        $this->clientId = $clientId;
        $this->status = $status;
        $this->duration = $duration;
        $this->amount = $amount;
        $this->paymentMethod = $paymentMethod;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getClientId(): int
    {
        return $this->clientId;
    }

    public function getStatus(): CreditStatus
    {
        return $this->status;
    }

    public function changeState(CreditStatus $status): Credit
    {
        $this->status = $status;

        return $this;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getDuration(): int
    {
        return $this->duration;
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }
}
