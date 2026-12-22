<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** How a P3 pin drives its line: the two bits its P3CFGA and P3CFGB registers hold for it. */
enum PN532PinMode: int
{
    case OPEN_DRAIN = 0x00;
    case QUASI_BIDIRECTIONAL = 0x01;
    case INPUT = 0x02;
    case PUSH_PULL = 0x03;
}
