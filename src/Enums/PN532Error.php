<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

/** The error codes in a reply's status byte, user manual UM0701-02 table 12. */
enum PN532Error: int
{
    case TIMEOUT = 0x01;
    case CRC = 0x02;
    case PARITY = 0x03;
    case BIT_COUNT = 0x04;
    case MIFARE_FRAMING = 0x05;
    case BIT_COLLISION = 0x06;
    case COMMUNICATION_BUFFER = 0x07;
    case RF_BUFFER_OVERFLOW = 0x09;
    case FIELD_TIMEOUT = 0x0A;
    case RF_PROTOCOL = 0x0B;
    case OVERHEATING = 0x0D;
    case INTERNAL_BUFFER_OVERFLOW = 0x0E;
    case INVALID_PARAMETER = 0x10;
    case UNSUPPORTED_DEP_COMMAND = 0x12;
    case DATA_FORMAT = 0x13;
    case AUTHENTICATION = 0x14;
    case UID_CHECK = 0x23;
    case INVALID_STATE = 0x25;
    case INTERFACE_RESTRICTION = 0x26;
    case COMMAND_CONTEXT = 0x27;
    case RELEASED = 0x29;
    case CARD_CHANGED = 0x2A;
    case CARD_MISSING = 0x2B;
    case NFCID3_MISMATCH = 0x2C;
    case OVERCURRENT = 0x2D;
    case MISSING_NAD = 0x2E;
}
