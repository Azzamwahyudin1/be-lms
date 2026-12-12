<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case PENGAJAR = 'pengajar';
    case MURID = 'murid';
}
