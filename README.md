# Lumen10 Certificados (`mod_piquetcert`) — v3.0.2

**Sistema Institucional de Certificação, Diplomas Frente e Verso, Histórico Escolar Ponderado e Registro Criptográfico Imutável para Moodle.**

- **Componente Moodle:** `mod_piquetcert`
- **Versão:** `3.0.2` (`2026112500`)
- **Compatibilidade:** Moodle `4.5 LTS` até `5.2+` (PHP `8.1+` / `8.3+`)
- **Autor e Titular Exclusivo:** Carlos Antonio de Oliveira Piquet (`carlos.piquet2016@gmail.com`)
- **Licença:** **Software Proprietário — Todos os Direitos Reservados** (consulte [`PROPRIEDADE_INTELECTUAL.md`](./PROPRIEDADE_INTELECTUAL.md))

---

## Visão Geral

O **Lumen10 Certificados (`mod_piquetcert`)** transforma o Moodle em uma **Secretaria Acadêmica Digital** com governança institucional, segregação de autoridades e rastreabilidade criptográfica:

1. **Diploma Oficial Frente e Verso (A4 Paisagem em Alta Resolução)**
   - **Anverso:** identidade institucional, 5 molduras vetoriais ou moldura personalizada, marca d'água translúcida, dados civis e carimbo determinístico de assinatura da Diretoria.
   - **Verso:** Histórico Escolar completo com disciplinas, cargas horárias, turmas, notas, Coeficiente de Rendimento (CR) ponderado, fundamentação legal, livro/folha de registro, assinatura da Secretaria e QR Code dinâmico.
2. **Histórico Escolar Multi-Curso e CR Ponderado Automático**
   - Consolida automaticamente notas, cargas horárias e docentes a partir de um curso único, disciplinas selecionadas ou categoria curricular inteira, calculando a média ponderada exclusivamente quando todos os critérios acadêmicos estão cumpridos.
3. **Governança Multi-Autoridade e Segregação de Poderes**
   - Separa formalmente os papéis de **Direção (`director`)**, **Análise (`review`)**, **Registro (`register`)**, **Expedição (`issue`)**, **Cancelamento (`cancel`)** e **Auditoria (`audit`)**.
   - Configuração técnica do Moodle não concede expedição automática sem autorização institucional; sessões simuladas (*"Logar como"*) são bloqueadas.
   - Cursos livres/eventos podem ter primeira emissão automática após o cumprimento integral dos requisitos aprovados; pós-graduação *lato sensu* segue fluxo formal de solicitação, análise, registro e expedição de 1ª e 2ª vias.
4. **Motor de Elegibilidade e Bloqueios Cautelares**
   - Integração com nota mínima, conclusão, presença validada, Trabalho de Conclusão de Curso com banca (`mod_lumen10tcc`) e prontuário acadêmico, além de bloqueios cautelares individuais ou globais auditados.
5. **Imutabilidade Criptográfica (`SHA-256`) e Verificação Pública**
   - Documentos emitidos são congelados com hash `SHA-256` (downloads futuros entregam exatamente o mesmo binário oficial, recusando regeneração silenciosa em caso de divergência) e registrados em trilha `piquetcert_audit` com hashes encadeados verificáveis.
   - Portal público de verificação (`verify.php`) por código UUID ou QR Code com proteção de dados pessoais (LGPD).

---

## Aviso de Propriedade Intelectual

> **TODOS OS DIREITOS RESERVADOS — COPYRIGHT © 2026 CARLOS ANTONIO DE OLIVEIRA PIQUET.**  
> Este repositório é disponibilizado exclusivamente para referência institucional e auditoria autorizada. É **expressamente proibida** a cópia, redistribuição, comercialização, engenharia reversa ou criação de obras derivadas sem autorização prévia, expressa e por escrito do autor titular, nos termos da Lei do Software (Lei nº 9.609/1998), Lei de Direitos Autorais (Lei nº 9.610/1998) e Convenção de Berna. Leia integralmente [`PROPRIEDADE_INTELECTUAL.md`](./PROPRIEDADE_INTELECTUAL.md).
