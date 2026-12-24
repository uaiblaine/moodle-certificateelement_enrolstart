# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## Unreleased

### Security

- A deletion request leaves a marker in place of the frozen date, so the certificate prints none
  instead of reading the enrolments again, and deletes the stored PDF that printed it. The PDF goes
  first, and data that cannot be written back whole is still erased: a deletion never leaves the copy in place.
- The date is escaped before it reaches the PDF's HTML: its words come from a language pack.
- A disabled element type no longer freezes the date into new certificate issues.

### Fixed

- The start date is written in the site's time zone; it was in the time zone of whoever or whatever
  generated the PDF, so the same certificate could show two different days.
- The help of the date format says so too: it still named the time zone the certificate is generated in
  (version 2026100503).

### Added

- The `{{enrolment:startdate}}` certificate variable, with the element's date formats, for the
  paragraph element of `tool_certificate` 2026121400. It prints the date the element prints for the
  same issue (version 2026100502).
- The "Enrolment start date" certificate element: the earliest start among the learner's enrolments
  in the course, the date the enrolment was created standing in when the method records no start
  date. The date is stored with the certificate issue when it is created (version 2026100500).

### Changed

- A real privacy provider replaces the null provider (version 2026100501): a data request exports
  the enrolment start date stored with the certificate issue, and a deletion request removes it
  from the issue's data, leaving the rest of the data in place.
- Release zips and GitHub downloads now carry `lang/pt_br`, with every other language in the
  repository: many sites install straight from GitHub. The package for the Moodle plugins
  directory stays English-only and is built apart.
