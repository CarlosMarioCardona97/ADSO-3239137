<?php

namespace App\Domain;

/** Roles of internal operators. The official is not a user: it has no role. */
enum Role: string
{
    case Admin = 'admin';
    case Archivist = 'archivist';
}
