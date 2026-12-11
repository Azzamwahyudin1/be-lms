<?php

namespace App\Enums;

enum StatusBelajar: string
{
    case BELUM_DIMULAI = 'belum_dimulai';
    case BERLANGSUNG = 'berlangsung';
    case SELESAI = 'selesai';
}
