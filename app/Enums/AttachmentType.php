<?php

namespace App\Enums;

enum AttachmentType: string
{
    case IMAGE = 'image';
    case DOCUMENT = 'document';
    case VIDEO = 'video';
    case OTHER = 'other';
}
