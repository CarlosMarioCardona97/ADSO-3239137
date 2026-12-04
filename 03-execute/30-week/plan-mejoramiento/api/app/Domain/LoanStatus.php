<?php

namespace App\Domain;

/** COMPUTED loan status (article VII): it is never stored in the database. */
enum LoanStatus: string
{
    case Open = 'open';
    case Overdue = 'overdue';
    case Closed = 'closed';
}
