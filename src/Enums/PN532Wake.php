<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** What may wake the chip from PowerDown, each by its bit. */
enum PN532Wake: int
{
    case INT0 = 0x01;
    case INT1 = 0x02;
    case RF = 0x08;
    case HSU = 0x10;
    case SPI = 0x20;
    case GPIO = 0x40;
    case I2C = 0x80;
}
