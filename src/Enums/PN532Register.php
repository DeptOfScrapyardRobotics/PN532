<?php

namespace DeptOfScrapyardRobotics\Sensors\PN532\Enums;

use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\PN532RegisterValue;
use DeptOfScrapyardRobotics\Sensors\PN532\Breakouts\Registers;

/**
 * Every register ReadRegister and WriteRegister reach, by its 16-bit address: the 8051's SFRs at 0xFFxx, and the
 * memory-mapped ones of the power control and the contactless front end (CIU) at 0x61xx to 0x63xx.
 */
enum PN532Register: int
{
    case PCON = 0xFF87;
    case RWL = 0xFF9A;
    case TWL = 0xFF9B;
    case FIFOFS = 0xFF9C;
    case FIFOFF = 0xFF9D;
    case SFF = 0xFF9E;
    case FIT = 0xFF9F;
    case FITEN = 0xFFA1;
    case FDATA = 0xFFA2;
    case FSIZE = 0xFFA3;
    case IE0 = 0xFFA8;
    case SPI_CONTROL = 0xFFA9;
    case SPI_STATUS = 0xFFAA;
    case HSU_STA = 0xFFAB;
    case HSU_CTR = 0xFFAC;
    case HSU_PRE = 0xFFAD;
    case HSU_CNT = 0xFFAE;
    case P3 = 0xFFB0;
    case IP0 = 0xFFB8;
    case CIU_COMMAND_SFR = 0xFFD1;
    case IEN1 = 0xFFE8;
    case P7CFGA = 0xFFF4;
    case P7CFGB = 0xFFF5;
    case P7 = 0xFFF7;
    case IP1 = 0xFFF8;
    case P3CFGA = 0xFFFC;
    case P3CFGB = 0xFFFD;
    case CONFIG_I0_I1 = 0x6103;
    case OBSERVE_TESTBUS = 0x6104;
    case DATA_RNG = 0x6105;
    case CONTROL_SWITCH_RNG = 0x6106;
    case GPIRQ = 0x6107;
    case LDO = 0x6109;
    case I2C_WU_CONTROL = 0x610A;
    case ANDET_CONTROL = 0x610C;
    case NFC_WI_CONTROL = 0x610E;
    case PCR_CFR = 0x6200;
    case PCR_CER = 0x6201;
    case PCR_ILR = 0x6202;
    case PCR_CONTROL = 0x6203;
    case PCR_STATUS = 0x6204;
    case PCR_WAKEUPEN = 0x6205;
    case CIU_MODE = 0x6301;
    case CIU_TX_MODE = 0x6302;
    case CIU_RX_MODE = 0x6303;
    case CIU_TX_CONTROL = 0x6304;
    case CIU_TX_AUTO = 0x6305;
    case CIU_TX_SEL = 0x6306;
    case CIU_RX_SEL = 0x6307;
    case CIU_RX_THRESHOLD = 0x6308;
    case CIU_DEMOD = 0x6309;
    case CIU_FEL_NFC1 = 0x630A;
    case CIU_FEL_NFC2 = 0x630B;
    case CIU_MIF_NFC = 0x630C;
    case CIU_MANUAL_RCV = 0x630D;
    case CIU_TYPE_B = 0x630E;
    case CIU_CRC_RESULT_MSB = 0x6311;
    case CIU_CRC_RESULT_LSB = 0x6312;
    case CIU_GS_N_OFF = 0x6313;
    case CIU_MOD_WIDTH = 0x6314;
    case CIU_TX_BIT_PHASE = 0x6315;
    case CIU_RF_CFG = 0x6316;
    case CIU_GS_N_ON = 0x6317;
    case CIU_CW_GS_P = 0x6318;
    case CIU_MOD_GS_P = 0x6319;
    case CIU_T_MODE = 0x631A;
    case CIU_T_PRESCALER = 0x631B;
    case CIU_T_RELOAD_HI = 0x631C;
    case CIU_T_RELOAD_LO = 0x631D;
    case CIU_T_COUNTER_HI = 0x631E;
    case CIU_T_COUNTER_LO = 0x631F;
    case CIU_TEST_SEL1 = 0x6321;
    case CIU_TEST_SEL2 = 0x6322;
    case CIU_TEST_PIN_EN = 0x6323;
    case CIU_TEST_PIN_VALUE = 0x6324;
    case CIU_TEST_BUS = 0x6325;
    case CIU_AUTO_TEST = 0x6326;
    case CIU_VERSION = 0x6327;
    case CIU_ANALOG_TEST = 0x6328;
    case CIU_TEST_DAC1 = 0x6329;
    case CIU_TEST_DAC2 = 0x632A;
    case CIU_TEST_ADC = 0x632B;
    case CIU_RF_LEVEL_DET = 0x632F;
    case CIU_SIC_CLK_EN = 0x6330;
    case CIU_COMMAND = 0x6331;
    case CIU_COMM_I_EN = 0x6332;
    case CIU_DIV_I_EN = 0x6333;
    case CIU_COMM_IRQ = 0x6334;
    case CIU_DIV_IRQ = 0x6335;
    case CIU_ERROR = 0x6336;
    case CIU_STATUS1 = 0x6337;
    case CIU_STATUS2 = 0x6338;
    case CIU_FIFO_DATA = 0x6339;
    case CIU_FIFO_LEVEL = 0x633A;
    case CIU_WATER_LEVEL = 0x633B;
    case CIU_CONTROL = 0x633C;
    case CIU_BIT_FRAMING = 0x633D;
    case CIU_COLL = 0x633E;

    /** @return class-string<PN532RegisterValue> the breakout class that names this register's bits */
    public function breakout(): string
    {
        return match ($this) {
            self::PCON => Registers\PN532Pcon::class,
            self::RWL => Registers\PN532Rwl::class,
            self::TWL => Registers\PN532Twl::class,
            self::FIFOFS => Registers\PN532Fifofs::class,
            self::FIFOFF => Registers\PN532Fifoff::class,
            self::SFF => Registers\PN532Sff::class,
            self::FIT => Registers\PN532Fit::class,
            self::FITEN => Registers\PN532Fiten::class,
            self::FDATA => Registers\PN532Fdata::class,
            self::FSIZE => Registers\PN532Fsize::class,
            self::IE0 => Registers\PN532Ie0::class,
            self::SPI_CONTROL => Registers\PN532SpiControl::class,
            self::SPI_STATUS => Registers\PN532SpiStatus::class,
            self::HSU_STA => Registers\PN532HsuSta::class,
            self::HSU_CTR => Registers\PN532HsuCtr::class,
            self::HSU_PRE => Registers\PN532HsuPre::class,
            self::HSU_CNT => Registers\PN532HsuCnt::class,
            self::P3 => Registers\PN532P3::class,
            self::IP0 => Registers\PN532Ip0::class,
            self::CIU_COMMAND_SFR => Registers\PN532CiuCommandSfr::class,
            self::IEN1 => Registers\PN532Ien1::class,
            self::P7CFGA => Registers\PN532P7cfga::class,
            self::P7CFGB => Registers\PN532P7cfgb::class,
            self::P7 => Registers\PN532P7::class,
            self::IP1 => Registers\PN532Ip1::class,
            self::P3CFGA => Registers\PN532P3cfga::class,
            self::P3CFGB => Registers\PN532P3cfgb::class,
            self::CONFIG_I0_I1 => Registers\PN532ConfigI0I1::class,
            self::OBSERVE_TESTBUS => Registers\PN532ObserveTestbus::class,
            self::DATA_RNG => Registers\PN532DataRng::class,
            self::CONTROL_SWITCH_RNG => Registers\PN532ControlSwitchRng::class,
            self::GPIRQ => Registers\PN532Gpirq::class,
            self::LDO => Registers\PN532Ldo::class,
            self::I2C_WU_CONTROL => Registers\PN532I2cWuControl::class,
            self::ANDET_CONTROL => Registers\PN532AndetControl::class,
            self::NFC_WI_CONTROL => Registers\PN532NfcWiControl::class,
            self::PCR_CFR => Registers\PN532PcrCfr::class,
            self::PCR_CER => Registers\PN532PcrCer::class,
            self::PCR_ILR => Registers\PN532PcrIlr::class,
            self::PCR_CONTROL => Registers\PN532PcrControl::class,
            self::PCR_STATUS => Registers\PN532PcrStatus::class,
            self::PCR_WAKEUPEN => Registers\PN532PcrWakeupen::class,
            self::CIU_MODE => Registers\PN532CiuMode::class,
            self::CIU_TX_MODE => Registers\PN532CiuTxMode::class,
            self::CIU_RX_MODE => Registers\PN532CiuRxMode::class,
            self::CIU_TX_CONTROL => Registers\PN532CiuTxControl::class,
            self::CIU_TX_AUTO => Registers\PN532CiuTxAuto::class,
            self::CIU_TX_SEL => Registers\PN532CiuTxSel::class,
            self::CIU_RX_SEL => Registers\PN532CiuRxSel::class,
            self::CIU_RX_THRESHOLD => Registers\PN532CiuRxThreshold::class,
            self::CIU_DEMOD => Registers\PN532CiuDemod::class,
            self::CIU_FEL_NFC1 => Registers\PN532CiuFelNfc1::class,
            self::CIU_FEL_NFC2 => Registers\PN532CiuFelNfc2::class,
            self::CIU_MIF_NFC => Registers\PN532CiuMifNfc::class,
            self::CIU_MANUAL_RCV => Registers\PN532CiuManualRcv::class,
            self::CIU_TYPE_B => Registers\PN532CiuTypeB::class,
            self::CIU_CRC_RESULT_MSB => Registers\PN532CiuCrcResultMsb::class,
            self::CIU_CRC_RESULT_LSB => Registers\PN532CiuCrcResultLsb::class,
            self::CIU_GS_N_OFF => Registers\PN532CiuGsNOff::class,
            self::CIU_MOD_WIDTH => Registers\PN532CiuModWidth::class,
            self::CIU_TX_BIT_PHASE => Registers\PN532CiuTxBitPhase::class,
            self::CIU_RF_CFG => Registers\PN532CiuRfCfg::class,
            self::CIU_GS_N_ON => Registers\PN532CiuGsNOn::class,
            self::CIU_CW_GS_P => Registers\PN532CiuCwGsP::class,
            self::CIU_MOD_GS_P => Registers\PN532CiuModGsP::class,
            self::CIU_T_MODE => Registers\PN532CiuTMode::class,
            self::CIU_T_PRESCALER => Registers\PN532CiuTPrescaler::class,
            self::CIU_T_RELOAD_HI => Registers\PN532CiuTReloadHi::class,
            self::CIU_T_RELOAD_LO => Registers\PN532CiuTReloadLo::class,
            self::CIU_T_COUNTER_HI => Registers\PN532CiuTCounterHi::class,
            self::CIU_T_COUNTER_LO => Registers\PN532CiuTCounterLo::class,
            self::CIU_TEST_SEL1 => Registers\PN532CiuTestSel1::class,
            self::CIU_TEST_SEL2 => Registers\PN532CiuTestSel2::class,
            self::CIU_TEST_PIN_EN => Registers\PN532CiuTestPinEn::class,
            self::CIU_TEST_PIN_VALUE => Registers\PN532CiuTestPinValue::class,
            self::CIU_TEST_BUS => Registers\PN532CiuTestBus::class,
            self::CIU_AUTO_TEST => Registers\PN532CiuAutoTest::class,
            self::CIU_VERSION => Registers\PN532CiuVersion::class,
            self::CIU_ANALOG_TEST => Registers\PN532CiuAnalogTest::class,
            self::CIU_TEST_DAC1 => Registers\PN532CiuTestDac1::class,
            self::CIU_TEST_DAC2 => Registers\PN532CiuTestDac2::class,
            self::CIU_TEST_ADC => Registers\PN532CiuTestAdc::class,
            self::CIU_RF_LEVEL_DET => Registers\PN532CiuRfLevelDet::class,
            self::CIU_SIC_CLK_EN => Registers\PN532CiuSicClkEn::class,
            self::CIU_COMMAND => Registers\PN532CiuCommand::class,
            self::CIU_COMM_I_EN => Registers\PN532CiuCommIEn::class,
            self::CIU_DIV_I_EN => Registers\PN532CiuDivIEn::class,
            self::CIU_COMM_IRQ => Registers\PN532CiuCommIrq::class,
            self::CIU_DIV_IRQ => Registers\PN532CiuDivIrq::class,
            self::CIU_ERROR => Registers\PN532CiuError::class,
            self::CIU_STATUS1 => Registers\PN532CiuStatus1::class,
            self::CIU_STATUS2 => Registers\PN532CiuStatus2::class,
            self::CIU_FIFO_DATA => Registers\PN532CiuFifoData::class,
            self::CIU_FIFO_LEVEL => Registers\PN532CiuFifoLevel::class,
            self::CIU_WATER_LEVEL => Registers\PN532CiuWaterLevel::class,
            self::CIU_CONTROL => Registers\PN532CiuControl::class,
            self::CIU_BIT_FRAMING => Registers\PN532CiuBitFraming::class,
            self::CIU_COLL => Registers\PN532CiuColl::class,
        };
    }

    /** The register's breakout for one byte read from it. */
    public function decode(int $byte): PN532RegisterValue
    {
        return ($this->breakout())::fromByte($byte);
    }

    /** Whether the chip only reports through it: status, results and its version. */
    public function readOnly(): bool
    {
        return in_array($this, [
            self::PCR_STATUS, self::CIU_ERROR, self::CIU_STATUS1, self::CIU_CRC_RESULT_MSB, self::CIU_CRC_RESULT_LSB,
            self::CIU_T_COUNTER_HI, self::CIU_T_COUNTER_LO, self::CIU_TEST_BUS, self::CIU_VERSION, self::CIU_TEST_ADC,
        ], true);
    }
}
