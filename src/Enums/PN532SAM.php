<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** How a secure element on the chip's SAM pins takes part, for SAMConfiguration. */
enum PN532SAM: int
{
    case NORMAL = 0x01;
    case VIRTUAL_CARD = 0x02;
    case WIRED_CARD = 0x03;
    case DUAL_CARD = 0x04;
}
