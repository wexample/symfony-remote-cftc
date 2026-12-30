<?php

namespace Wexample\SymfonyRemoteCftc\Enum;

/**
 * Who holds a future, as the Commitments of Traders tell them apart.
 */
enum TraderGroup: string
{
    /** Those trading it for its price alone: funds, large traders (`noncommercial`). */
    case Speculators = 'speculators';

    /** Those whose business it is: miners, refiners, banks covering their dealings (`commercial`). */
    case Hedgers = 'hedgers';

    /** Those holding too little to be reported (`nonreportable`). */
    case Small = 'small';
}
