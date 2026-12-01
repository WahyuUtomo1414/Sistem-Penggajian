<?php

namespace App\Models;

abstract class BaseTransactionModel extends BaseDomainModel
{
    // Transaksi tidak otomatis memiliki kolom active atau status_id.
}
