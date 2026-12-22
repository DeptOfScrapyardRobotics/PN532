# Security Policy

## Supported versions

pn532 is pre-1.0. No 0.x release receives security fixes or advisories; fixes land in the
next release line. Security support starts with 1.0.

| Version | Security fixes |
|---------|----------------|
| < 1.0   | No             |

## Reporting a vulnerability

Please don't open a public issue for a security problem.

Report it privately through GitHub: the **Report a vulnerability** button on this repository's
**Security** tab. If that isn't available, email **info@projectsaturnstudios.com**.

Include what you found, the affected version, the adapter and hardware in use, and steps to
reproduce. Reports are read and weighed for the release line in development; before 1.0 there is
no response-time commitment.

## Security model

pn532 is plain PHP. It sends PN532 host frames over the SPI, I2C or UART transport
`scrapyard-io/framework` hands it, and holds no native code of its own. What a PHP process may
touch is decided below it: the adapter (`microscrap/scrapyard-linux` over ext-posi,
`microscrap/scrapyard-ftdi` over ext-ftdi) and the operating system's permissions on the bus or USB
device. Grant those through device groups or udev rules scoped to the hardware, not by running PHP
as root.

- **Configuration is trusted input.** `conjure()` connects whatever bus and pins the
  `circuits.pn532` config names. Keep that config under the app's control.
- **Frames are checked.** Every reply's length, checksums and reply code are checked, and a
  command that is refused or not answered in time throws instead of returning partial data.
- **Tag data is untrusted input.** A UID is public and can be copied; do not treat one as proof of
  who holds a tag. Bytes read from a tag come from whoever wrote it: validate them before use.
- **Keys are the app's.** A MIFARE key is passed in and never kept or logged by the package. Keep
  keys out of your own logs, and do not log raw frames, which carry keys and tag data.
- **Writes are the app's decision.** The package writes the block, page or register it is told
  to. It does not know which tag blocks are safe: a wrong write to a Classic sector trailer or an
  NTAG lock page cannot be undone.

A report is in scope when this package sends a frame it was not asked to, accepts a damaged
reply as good, or leaks a key it was handed. Weaknesses in an adapter, an extension, the PN532's
firmware or a tag's own cryptography belong to their makers.
