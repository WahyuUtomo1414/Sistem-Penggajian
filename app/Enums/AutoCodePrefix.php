<?php

namespace App\Enums;

enum AutoCodePrefix: string
{
    case Position = 'JOB';
    case Employee = 'EMP';
    case Payroll = 'PAY';
}
