<?php

namespace App\Traits;

trait ChileTimezone
{
    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->setTimezone(new \DateTimeZone('America/Santiago'))
                    ->format('d/m/Y H:i:s');
    }
}