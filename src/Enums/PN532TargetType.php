<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/**
 * The kinds of target, by the codes InAutoPoll uses. InListPassiveTarget takes the first five, which are also its
 * own baud rate and modulation codes.
 */
enum PN532TargetType: int
{
    case TYPE_A = 0x00;
    case PASSIVE_212 = 0x01;
    case PASSIVE_424 = 0x02;
    case TYPE_B = 0x03;
    case JEWEL = 0x04;
    case MIFARE = 0x10;
    case FELICA_212 = 0x11;
    case FELICA_424 = 0x12;
    case ISO_4A = 0x20;
    case ISO_4B = 0x23;
    case DEP_106 = 0x40;
    case DEP_212 = 0x41;
    case DEP_424 = 0x42;
    case ACTIVE_106 = 0x80;
    case ACTIVE_212 = 0x81;
    case ACTIVE_424 = 0x82;
}
