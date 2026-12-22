<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** The host commands, by command code; the chip's reply code is one more. User manual UM0701-02 section 7. */
enum PN532Command: int
{
    case DIAGNOSE = 0x00;
    case GET_FIRMWARE_VERSION = 0x02;
    case GET_GENERAL_STATUS = 0x04;
    case READ_REGISTER = 0x06;
    case WRITE_REGISTER = 0x08;
    case READ_GPIO = 0x0C;
    case WRITE_GPIO = 0x0E;
    case SET_SERIAL_BAUD_RATE = 0x10;
    case SET_PARAMETERS = 0x12;
    case SAM_CONFIGURATION = 0x14;
    case POWER_DOWN = 0x16;
    case RF_CONFIGURATION = 0x32;
    case RF_REGULATION_TEST = 0x58;
    case IN_JUMP_FOR_DEP = 0x56;
    case IN_JUMP_FOR_PSL = 0x46;
    case IN_LIST_PASSIVE_TARGET = 0x4A;
    case IN_ATR = 0x50;
    case IN_PSL = 0x4E;
    case IN_DATA_EXCHANGE = 0x40;
    case IN_COMMUNICATE_THRU = 0x42;
    case IN_DESELECT = 0x44;
    case IN_RELEASE = 0x52;
    case IN_SELECT = 0x54;
    case IN_AUTO_POLL = 0x60;
    case TG_INIT_AS_TARGET = 0x8C;
    case TG_SET_GENERAL_BYTES = 0x92;
    case TG_GET_DATA = 0x86;
    case TG_SET_DATA = 0x8E;
    case TG_SET_META_DATA = 0x94;
    case TG_GET_INITIATOR_COMMAND = 0x88;
    case TG_RESPONSE_TO_INITIATOR = 0x90;
    case TG_GET_TARGET_STATUS = 0x8A;
}
