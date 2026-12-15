<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Organiser = 'organiser';
    case Attendee = 'attendee';

}
