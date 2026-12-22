---
type: Reference
title: Registers
description: The 98 registers ReadRegister and WriteRegister reach, each with its breakout class and its fields, and the two settings that span registers.
resource: src/Breakouts/Registers/
tags: [registers, breakouts, sfr, ciu]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-22T16:15:00Z }
sources:
  - id: enum
    resource: src/Enums/PN532Register.php
    title: PN532Register
  - id: trait
    resource: src/Concerns/PN532Registers.php
    title: PN532Registers
  - id: manual
    resource: https://www.nxp.com/docs/en/user-guide/141520.pdf
    title: PN532 User Manual UM0701-02
  - id: datasheet
    resource: https://www.nxp.com/docs/en/nxp/data-sheets/PN532_C1.pdf
    title: PN532/C1 data sheet
---

# Reading and writing

`readRegisters(PN532Register ...)` reads up to 131 in one command and returns a breakout for each, in the order asked for; `writeRegisters(PN532RegisterValue ...)` writes up to 87.[^trait] Each breakout is a `readonly` `DataRegister` in `Breakouts\Registers`: `fromByte()` then `toByte()` gives every byte back, reserved bits included, `none()` is all clear, and `register()` names its address. `PN532Register::readOnly()` lists the ten the chip only reports through; writing one throws.[^enum]

A write goes to the chip as it is. Some reads take a byte out of a FIFO, and some writes acknowledge an interrupt, change a pin's driver or turn the host interface off: read first, and change only the field meant.

`pinMode(30..35, ?PN532PinMode)` reads or sets one P3 pin's mode across P3CFGA and P3CFGB and leaves the other pins. `configureTimer()` writes the CIU timer's prescaler and reload across their four registers, and `timerCounter()` reads its count.

# The map

The firmware exposes the SFRs in UM0701-02 table 14 at FFxx. The other addresses are from PN532/C1 table 288. Reserved addresses and firmware-private CPU SFRs are excluded. Fields run from bit 7 to bit 0. A suffix gives the width in bits. Unspecified reset bits use zero in none().

| Address | Register | Breakout | Fields |
|---|---|---|---|
| FF87 | PCON | `PN532Pcon` | smod -5 cpu_pd - |
| FF9A | RWL | `PN532Rwl` | receive_water:8 |
| FF9B | TWL | `PN532Twl` | transmit_water:8 |
| FF9C | FIFOFS | `PN532Fifofs` | transmit_free:8 |
| FF9D | FIFOFF | `PN532Fifoff` | receive_full:8 |
| FF9E | SFF | `PN532Sff` | fifo_enabled - twll tff tfe rwlh rff rfe |
| FF9F | FIT | `PN532Fit` | reset - collision tx_low tx_full rx_high overrun rx_full |
| FFA1 | FITEN | `PN532Fiten` | tx_flush rx_flush collision tx_low tx_full rx_high overrun rx_full |
| FFA2 | FDATA | `PN532Fdata` | data:8 |
| FFA3 | FSIZE | `PN532Fsize` | receive_size:8 |
| FFA8 | IE0 | `PN532Ie0` | global_enable nfc_wi timer2 debug_uart timer1 int1 timer0 int0 |
| FFA9 | SPI_CONTROL | `PN532SpiControl` | -2 enable - cpha cpol ie1 ie0 |
| FFAA | SPI_STATUS | `PN532SpiStatus` | -4 tx_fifo_empty overrun - ready |
| FFAB | HSU_STA | `PN532HsuSta` | set_bit -2 disable_preamble overrun_enable frame_error_enable overrun frame_error |
| FFAC | HSU_CTR | `PN532HsuCtr` | wakeup start_frame tx_stop:2 rx_stop tx_enable rx_enable soft_reset_n |
| FFAD | HSU_PRE | `PN532HsuPre` | prescaler:8 |
| FFAE | HSU_CNT | `PN532HsuCnt` | counter:8 |
| FFB0 | P3 | `PN532P3` | -2 p35 p34 p33 p32 p31 p30 |
| FFB8 | IP0 | `PN532Ip0` | - nfc_wi timer2 debug_uart timer1 int1 timer0 int0 |
| FFD1 | CIU_COMMAND_SFR | `PN532CiuCommandSfr` | -2 receiver_off power_down command:4 |
| FFE8 | IEN1 | `PN532Ien1` | gpio - host i2c ciu0 ciu1 - overcurrent |
| FFF4 | P7CFGA | `PN532P7cfga` | -5 p72 p71 p70 |
| FFF5 | P7CFGB | `PN532P7cfgb` | -5 p72 p71 p70 |
| FFF7 | P7 | `PN532P7` | -5 p72 p71 p70 |
| FFF8 | IP1 | `PN532Ip1` | gpio - host i2c ciu0 ciu1 - overcurrent |
| FFFC | P3CFGA | `PN532P3cfga` | -2 p35 p34 p33 p32 p31 p30 |
| FFFD | P3CFGB | `PN532P3cfgb` | -2 p35 p34 p33 p32 p31 p30 |
| 6103 | CONFIG_I0_I1 | `PN532ConfigI0I1` | int1_pol - pad_i1 - pad_i0 en_selif selif:2 |
| 6104 | OBSERVE_TESTBUS | `PN532ObserveTestbus` | -7 observe_ciu |
| 6105 | DATA_RNG | `PN532DataRng` | data:8 |
| 6106 | CONTROL_SWITCH_RNG | `PN532ControlSwitchRng` | - hide_svdd overload switch_enable - request_rng data_ready - |
| 6107 | GPIRQ | `PN532Gpirq` | level_p71 level_p50 level_p35 level_p34 enable_p71 enable_p50 enable_p35 enable_p34 |
| 6109 | LDO | `PN532Ldo` | -2 overcurrent threshold:2 offset high_speed software_control |
| 610A | I2C_WU_CONTROL | `PN532I2cWuControl` | -5 write read enable |
| 610C | ANDET_CONTROL | `PN532AndetControl` | bottom top low_threshold:2 high_threshold:3 enable |
| 610E | NFC_WI_CONTROL | `PN532NfcWiControl` | -4 status - request clock |
| 6200 | PCR_CFR | `PN532PcrCfr` | -6 cpu_freq:2 |
| 6201 | PCR_CER | `PN532PcrCer` | -4 hsu_enable -3 |
| 6202 | PCR_ILR | `PN532PcrIlr` | - por_latched - enable_pdselif - gpirq int1 int0 |
| 6203 | PCR_CONTROL | `PN532PcrControl` | -6 clear_wakeup soft_reset |
| 6204 | PCR_STATUS | `PN532PcrStatus` | i2c gpio spi hsu ciu - int1 int0 |
| 6205 | PCR_WAKEUPEN | `PN532PcrWakeupen` | i2c gpio spi hsu ciu - int1 int0 |
| 6301 | CIU_MODE | `PN532CiuMode` | msb_first detect_sync tx_wait_rf rx_wait_rf pol_sigin mode_detect_off crc_preset:2 |
| 6302 | CIU_TX_MODE | `PN532CiuTxMode` | crc speed:3 inv_mod mix framing:2 |
| 6303 | CIU_RX_MODE | `PN532CiuRxMode` | crc speed:3 no_error multiple framing:2 |
| 6304 | CIU_TX_CONTROL | `PN532CiuTxControl` | invert_tx2_on invert_tx1_on invert_tx2_off invert_tx1_off tx2_cw check_rf tx2_enable tx1_enable |
| 6305 | CIU_TX_AUTO | `PN532CiuTxAuto` | auto_rf_off force_100_ask auto_wakeup - ca_on initial_rf_on tx2_auto tx1_auto |
| 6306 | CIU_TX_SEL | `PN532CiuTxSel` | load_mod:2 driver:2 sig_out:4 |
| 6307 | CIU_RX_SEL | `PN532CiuRxSel` | uart:2 wait:6 |
| 6308 | CIU_RX_THRESHOLD | `PN532CiuRxThreshold` | min_level:4 - collision_level:3 |
| 6309 | CIU_DEMOD | `PN532CiuDemod` | add_iq:2 fix_iq - tau_receive:2 tau_sync:2 |
| 630A | CIU_FEL_NFC1 | `PN532CiuFelNfc1` | sync_length:2 min_length:6 |
| 630B | CIU_FEL_NFC2 | `PN532CiuFelNfc2` | wait_selected short_slot max_length:6 |
| 630C | CIU_MIF_NFC | `PN532CiuMifNfc` | sens_miller:3 tau_miller:2 halted tx_wait:2 |
| 630D | CIU_MANUAL_RCV | `PN532CiuManualRcv` | - fast_filter delay_mf_so parity_disable large_bw_pll manual_hpcf hpcf:2 |
| 630E | CIU_TYPE_B | `PN532CiuTypeB` | require_sof require_eof - width no_tx_sof no_tx_eof tx_egt:2 |
| 6311 | CIU_CRC_RESULT_MSB | `PN532CiuCrcResultMsb` | result:8 |
| 6312 | CIU_CRC_RESULT_LSB | `PN532CiuCrcResultLsb` | result:8 |
| 6313 | CIU_GS_N_OFF | `PN532CiuGsNOff` | cw:4 mod:4 |
| 6314 | CIU_MOD_WIDTH | `PN532CiuModWidth` | width:8 |
| 6315 | CIU_TX_BIT_PHASE | `PN532CiuTxBitPhase` | change_clock phase:7 |
| 6316 | CIU_RF_CFG | `PN532CiuRfCfg` | level_amp rx_gain:3 rf_level:4 |
| 6317 | CIU_GS_N_ON | `PN532CiuGsNOn` | cw:4 mod:4 |
| 6318 | CIU_CW_GS_P | `PN532CiuCwGsP` | -2 conductance:6 |
| 6319 | CIU_MOD_GS_P | `PN532CiuModGsP` | -2 conductance:6 |
| 631A | CIU_T_MODE | `PN532CiuTMode` | auto gated:2 auto_restart prescaler_hi:4 |
| 631B | CIU_T_PRESCALER | `PN532CiuTPrescaler` | prescaler_lo:8 |
| 631C | CIU_T_RELOAD_HI | `PN532CiuTReloadHi` | reload:8 |
| 631D | CIU_T_RELOAD_LO | `PN532CiuTReloadLo` | reload:8 |
| 631E | CIU_T_COUNTER_HI | `PN532CiuTCounterHi` | counter:8 |
| 631F | CIU_T_COUNTER_LO | `PN532CiuTCounterLo` | counter:8 |
| 6321 | CIU_TEST_SEL1 | `PN532CiuTestSel1` | load_mod:2 sic_clock:2 sic_clock_d1 test_bus_bit:3 |
| 6322 | CIU_TEST_SEL2 | `PN532CiuTestSel2` | flip prbs9 prbs15 test_bus:5 |
| 6323 | CIU_TEST_PIN_EN | `PN532CiuTestPinEn` | enables:8 |
| 6324 | CIU_TEST_PIN_VALUE | `PN532CiuTestPinValue` | use_io pins:7 |
| 6325 | CIU_TEST_BUS | `PN532CiuTestBus` | data:8 |
| 6326 | CIU_AUTO_TEST | `PN532CiuAutoTest` | - amp_receive -2 self_test:4 |
| 6327 | CIU_VERSION | `PN532CiuVersion` | product:4 version:4 |
| 6328 | CIU_ANALOG_TEST | `PN532CiuAnalogTest` | aux1:4 aux2:4 |
| 6329 | CIU_TEST_DAC1 | `PN532CiuTestDac1` | -2 value:6 |
| 632A | CIU_TEST_DAC2 | `PN532CiuTestDac2` | -2 value:6 |
| 632B | CIU_TEST_ADC | `PN532CiuTestAdc` | i:4 q:4 |
| 632F | CIU_RF_LEVEL_DET | `PN532CiuRfLevelDet` | -3 power_down -4 |
| 6330 | CIU_SIC_CLK_EN | `PN532CiuSicClkEn` | enable -3 error_bus_enable error_bus_bit:3 |
| 6331 | CIU_COMMAND | `PN532CiuCommand` | -2 receiver_off power_down command:4 |
| 6332 | CIU_COMM_I_EN | `PN532CiuCommIEn` | - tx rx idle high low error timer |
| 6333 | CIU_DIV_I_EN | `PN532CiuDivIEn` | -3 signal mode crc rf_on rf_off |
| 6334 | CIU_COMM_IRQ | `PN532CiuCommIrq` | set tx rx idle high low error timer |
| 6335 | CIU_DIV_IRQ | `PN532CiuDivIrq` | set -2 signal mode crc rf_on rf_off |
| 6336 | CIU_ERROR | `PN532CiuError` | write temperature rf overflow collision crc parity protocol |
| 6337 | CIU_STATUS1 | `PN532CiuStatus1` | irq1 crc_ok crc_ready irq0 timer_running rf_on high low |
| 6338 | CIU_STATUS2 | `PN532CiuStatus2` | temp_clear - rf_freq_ok activated crypto_on modem:3 |
| 6339 | CIU_FIFO_DATA | `PN532CiuFifoData` | data:8 |
| 633A | CIU_FIFO_LEVEL | `PN532CiuFifoLevel` | flush level:7 |
| 633B | CIU_WATER_LEVEL | `PN532CiuWaterLevel` | -2 level:6 |
| 633C | CIU_CONTROL | `PN532CiuControl` | stop_timer start_timer id_to_fifo initiator - rx_last_bits:3 |
| 633D | CIU_BIT_FRAMING | `PN532CiuBitFraming` | start_send rx_align:3 - tx_last_bits:3 |
| 633E | CIU_COLL | `PN532CiuColl` | after_collision - invalid position:5 |

## CPU registers outside the firmware host interface

The [PN532/C1 data sheet, tables 288–289](https://www.nxp.com/docs/en/nxp/data-sheets/PN532_C1.pdf) describes the silicon. The [firmware manual, table 14](https://www.nxp.com/docs/en/user-guide/141520.pdf) limits which SFRs the host can address. These CPU addresses are listed here for cross-reference and excluded from the host enum.

| CPU SFR, hex | Function or host equivalent |
|---|---|
| 81, 82, 83 | SP, DPL, DPH |
| 88–8D | T01CON, T01MOD, T0L, T1L, T0H, T1H |
| 98, 99 | S0CON, S0BUF |
| C8–CD | T2CON, T2MOD, RCAP2L, RCAP2H, T2L, T2H |
| D0 | PSW |
| D2–D6 | Use CIU 6332–6336 |
| D8–DB | I2CCON, I2CSTA, I2CDAT, I2CADR |
| DF | Use CIU 6337 |
| E0 | ACC |
| E9–EF | Use CIU 6338–633E |
| F0, FA | B, XRAMP |

The firmware accepts both FFD1 and 6331 for CIU Command. The 98 host addresses therefore include one alias. Reserved test addresses 632C–632E are excluded. The map covers device registers. Arbitrary RAM is outside this API.

[^enum]: PN532Register
[^trait]: PN532Registers
