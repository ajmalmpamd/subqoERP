<?php

namespace App\Enums;

enum ToolLogStatus: string
{
    case Success = 'success';
    case Rejected = 'rejected';
    case Failed = 'failed';
}