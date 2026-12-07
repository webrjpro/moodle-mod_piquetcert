# Lumen10 Certificates (`mod_piquetcert`)

Version **3.0.4** · build **2026120700** · Moodle **4.5–5.2**.

Lumen10 Certificates is a Moodle activity for certificate generation, academic transcripts, institutional review and public verification of issued documents. English and Brazilian Portuguese are included.

Copyright © 2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>.
Licensed under the **GNU GPL v3 or later**. See [LICENSE](LICENSE) and the [copyright notice](PROPRIEDADE_INTELECTUAL.md).

## Features

- Generate landscape PDF certificates and academic transcripts with configurable logos, signature images and frames.
- Read official grades, workload and completion from Moodle; calculate workload-weighted transcript averages.
- Issue eligible open-course certificates individually or in batches.
- Register institutional programmes and explicitly appointed academic authorities; handle requests, review, registration, signed PDF publication, replacement copies, cancellations and security holds.
- Retain frozen official PDFs and SHA-256 integrity records. Subsequent downloads return the stored document.
- Verify a minimal issuance record through a public code or QR link. Complete PDFs require authentication and permission.
- Record activity views through Moodle events and support completion on viewing.

Signature images are visual elements. They do not validate ICP-Brasil signatures or confer accreditation. Regulated diplomas require institution-specific integration and validation; this plugin does not replace it.

## Requirements and optional integrations

**No other third-party plugin is required.** This ZIP contains one activity, `mod_piquetcert`, including its programme registry, authorities, requests, document storage, PDF generator, public verification and workload management. PDF and QR generation use libraries supplied by Moodle.

| Optional plugin | Integration |
| --- | --- |
| `mod_lumen10tcc` | Approved capstone project, final version and corrections |
| `mod_attendance` or `mod_aulaonline` | Validated attendance |
| `mod_lumen10prontuario` / `local_lumen10_prontuario` | Required academic record documents |

For independent operation, configure native Moodle grade/completion requirements and leave external capstone, attendance and document requirements disabled. Existing approved policies are not automatically changed. If an external requirement is enabled, its evidence must remain available; missing sources block new issuance.

## Installation and update

1. Back up the existing activity code, Moodle database and Moodledata.
2. Install the ZIP through **Site administration → Plugins → Install plugins**, or extract `piquetcert` into Moodle's `mod` directory. On installations with a `public` directory, use `public/mod/piquetcert`.
3. Complete the Moodle upgrade through Notifications or `php admin/cli/upgrade.php --non-interactive` from the Moodle root.
4. Add a Lumen10 Certificates activity to a course. Configure the design, native course workload and transcript sources.
5. Configure the programme, institution and authorities in **Certification and institutional registration**. Review and approve requirements before authorising new issuance.

This update does not authorise pending programmes, change grades or policies, or reissue historical certificates. Keep component `mod_piquetcert` and directory `piquetcert` so Moodle recognises an update.

## Privacy and testing

The plugin includes Moodle's Privacy API provider. Public verification does not expose tax IDs, identity documents, grades or complete PDFs. Security holds also suspend public verification.

Tests are in `tests/`. Use a separately configured Moodle PHPUnit database. Integration tests require their corresponding optional plugins; independent issuance and activity view tests do not. Never run synthetic PHPUnit data against production.

See [CHANGES.md](CHANGES.md) for release details. Source: [moodle-mod_piquetcert](https://github.com/webrjpro/moodle-mod_piquetcert).

## Português brasileiro

O **Lumen10 Certificados 3.0.4** é uma atividade de certificação, histórico escolar e registro institucional para Moodle 4.5–5.2. A licença é **GNU GPL v3 ou posterior**, preservando a autoria de Carlos Antonio de Oliveira Piquet.

**Funciona com apenas o Moodle e este plugin.** Formações, autoridades, solicitações, emissão, PDFs, novas vias e verificação pública fazem parte do mesmo componente. TCC, Presença, Aula ao Vivo e Prontuário são integrações opcionais. Para uso independente, configure notas/conclusão do próprio Moodle e desative apenas os requisitos externos que a instituição não utilizar. Requisitos externos já aprovados não são removidos automaticamente.

Para atualizar, faça backup e instale o ZIP pelo instalador de plugins. Preserve o diretório `piquetcert` e conclua a atualização em Notificações. Documentos emitidos, códigos, políticas e autoridades existentes são preservados. Uma imagem de assinatura não equivale à validação de assinatura digital ICP-Brasil; diplomas regulados dependem da validação e integração próprias da instituição.
