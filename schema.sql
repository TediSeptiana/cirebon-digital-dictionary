-- ============================================================
-- KAMUS DATABASE - PostgreSQL
-- ============================================================

CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE SCHEMA IF NOT EXISTS kamus;
SET search_path TO kamus, public;

-- ============================================================
-- IMPORT BATCHES
-- ============================================================
CREATE TABLE IF NOT EXISTS import_batches (
    id                  BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    source_filename     TEXT NOT NULL,
    source_hash         TEXT,
    total_rows          INTEGER,
    accepted_rows       INTEGER,
    rejected_rows       INTEGER,
    status              TEXT NOT NULL DEFAULT 'pending',
    started_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    completed_at        TIMESTAMPTZ,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_import_batches_status CHECK (
        status IN ('pending','processing','completed','completed_with_errors','failed')
    ),
    CONSTRAINT chk_import_batches_total_rows CHECK (total_rows IS NULL OR total_rows >= 0),
    CONSTRAINT chk_import_batches_accepted_rows CHECK (accepted_rows IS NULL OR accepted_rows >= 0),
    CONSTRAINT chk_import_batches_rejected_rows CHECK (rejected_rows IS NULL OR rejected_rows >= 0)
);

-- ============================================================
-- STAGING RAW
-- ============================================================
CREATE TABLE IF NOT EXISTS staging_kamus_raw (
    id                  BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    import_batch_id     BIGINT NOT NULL,
    source_row_number   INTEGER NOT NULL,
    headword            TEXT,
    form                TEXT,
    meaning             TEXT,
    example_cirebon     TEXT,
    example_indonesia   TEXT,
    relation            TEXT,
    raw_fields          JSONB,
    parse_status        TEXT NOT NULL DEFAULT 'pending',
    validation_error    TEXT,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_staging_import_batch
        FOREIGN KEY (import_batch_id) REFERENCES import_batches(id) ON DELETE CASCADE,
    CONSTRAINT chk_staging_parse_status CHECK (
        parse_status IN ('pending','accepted','rejected','duplicate','manual_review')
    ),
    CONSTRAINT uq_staging_batch_row UNIQUE (import_batch_id, source_row_number)
);

CREATE INDEX IF NOT EXISTS idx_staging_import_batch ON staging_kamus_raw(import_batch_id);
CREATE INDEX IF NOT EXISTS idx_staging_parse_status ON staging_kamus_raw(parse_status);
CREATE INDEX IF NOT EXISTS idx_staging_headword ON staging_kamus_raw(headword);

-- ============================================================
-- LEMMAS
-- ============================================================
CREATE TABLE IF NOT EXISTS lemmas (
    id              BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    headword        TEXT NOT NULL,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT now(),
    deleted_at      TIMESTAMPTZ,
    CONSTRAINT chk_lemmas_headword_not_blank CHECK (btrim(headword) <> '')
);

CREATE UNIQUE INDEX IF NOT EXISTS uq_lemmas_headword_active
    ON lemmas(headword) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_lemmas_headword ON lemmas(headword);
CREATE INDEX IF NOT EXISTS idx_lemmas_headword_trgm
    ON lemmas USING GIN(headword gin_trgm_ops);

-- ============================================================
-- LEXICAL ENTRIES
-- ============================================================
CREATE TABLE IF NOT EXISTS lexical_entries (
    id                  BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    lemma_id            BIGINT NOT NULL,
    form                TEXT NOT NULL,
    relation_type       TEXT NOT NULL DEFAULT 'base',
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    deleted_at          TIMESTAMPTZ,
    CONSTRAINT fk_lexical_entries_lemma
        FOREIGN KEY (lemma_id) REFERENCES lemmas(id) ON DELETE RESTRICT,
    CONSTRAINT chk_lexical_entries_form_not_blank CHECK (btrim(form) <> ''),
    CONSTRAINT chk_lexical_entries_relation_type CHECK (
        relation_type IN ('base','derived')
    )
);

CREATE UNIQUE INDEX IF NOT EXISTS uq_lexical_entries_active
    ON lexical_entries(lemma_id, form, relation_type) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_lexical_entries_lemma_id ON lexical_entries(lemma_id);
CREATE INDEX IF NOT EXISTS idx_lexical_entries_form ON lexical_entries(form);
CREATE INDEX IF NOT EXISTS idx_lexical_entries_form_trgm
    ON lexical_entries USING GIN(form gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_lexical_entries_relation_type ON lexical_entries(relation_type);

-- ============================================================
-- SENSES
-- ============================================================
CREATE TABLE IF NOT EXISTS senses (
    id                  BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    lexical_entry_id    BIGINT NOT NULL,
    sense_no            SMALLINT NOT NULL,
    meaning             TEXT,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    deleted_at          TIMESTAMPTZ,
    CONSTRAINT fk_senses_lexical_entry
        FOREIGN KEY (lexical_entry_id) REFERENCES lexical_entries(id) ON DELETE CASCADE,
    CONSTRAINT chk_senses_sense_no CHECK (sense_no > 0),
    CONSTRAINT chk_senses_meaning_not_blank CHECK (
        meaning IS NULL OR btrim(meaning) <> ''
    )
);

CREATE UNIQUE INDEX IF NOT EXISTS uq_senses_entry_sense_no_active
    ON senses(lexical_entry_id, sense_no) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS idx_senses_lexical_entry_id ON senses(lexical_entry_id);

-- ============================================================
-- EXAMPLES
-- ============================================================
CREATE TABLE IF NOT EXISTS examples (
    id                  BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    sense_id            BIGINT NOT NULL,
    example_cirebon     TEXT,
    example_indonesia   TEXT,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT fk_examples_sense
        FOREIGN KEY (sense_id) REFERENCES senses(id) ON DELETE CASCADE,
    CONSTRAINT chk_examples_not_empty CHECK (
        NULLIF(btrim(example_cirebon), '') IS NOT NULL
        OR NULLIF(btrim(example_indonesia), '') IS NOT NULL
    )
);

CREATE INDEX IF NOT EXISTS idx_examples_sense_id ON examples(sense_id);

-- ============================================================
-- ENTRY DERIVATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS entry_derivations (
    source_entry_id     BIGINT NOT NULL,
    derived_entry_id    BIGINT NOT NULL,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (source_entry_id, derived_entry_id),
    CONSTRAINT fk_entry_derivations_source
        FOREIGN KEY (source_entry_id) REFERENCES lexical_entries(id) ON DELETE CASCADE,
    CONSTRAINT fk_entry_derivations_derived
        FOREIGN KEY (derived_entry_id) REFERENCES lexical_entries(id) ON DELETE CASCADE,
    CONSTRAINT chk_entry_derivations_not_self CHECK (source_entry_id <> derived_entry_id)
);

CREATE INDEX IF NOT EXISTS idx_entry_derivations_source ON entry_derivations(source_entry_id);
CREATE INDEX IF NOT EXISTS idx_entry_derivations_derived ON entry_derivations(derived_entry_id);

-- ============================================================
-- UPDATED_AT TRIGGER
-- ============================================================
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    NEW.updated_at = now();
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_lemmas_updated_at ON lemmas;
CREATE TRIGGER trg_lemmas_updated_at
    BEFORE UPDATE ON lemmas FOR EACH ROW EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_lexical_entries_updated_at ON lexical_entries;
CREATE TRIGGER trg_lexical_entries_updated_at
    BEFORE UPDATE ON lexical_entries FOR EACH ROW EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_senses_updated_at ON senses;
CREATE TRIGGER trg_senses_updated_at
    BEFORE UPDATE ON senses FOR EACH ROW EXECUTE FUNCTION set_updated_at();

DROP TRIGGER IF EXISTS trg_examples_updated_at ON examples;
CREATE TRIGGER trg_examples_updated_at
    BEFORE UPDATE ON examples FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- ============================================================
-- VIEWS
-- ============================================================
CREATE OR REPLACE VIEW dictionary_search AS
SELECT
    l.id AS lemma_id, l.headword,
    le.id AS lexical_entry_id, le.form, le.relation_type,
    s.id AS sense_id, s.sense_no, s.meaning,
    e.id AS example_id, e.example_cirebon, e.example_indonesia
FROM lemmas l
JOIN lexical_entries le ON le.lemma_id = l.id AND le.deleted_at IS NULL
LEFT JOIN senses s ON s.lexical_entry_id = le.id AND s.deleted_at IS NULL
LEFT JOIN examples e ON e.sense_id = s.id
WHERE l.deleted_at IS NULL;

CREATE OR REPLACE VIEW dictionary_derivations AS
SELECT
    d.source_entry_id,
    source_lemma.id AS source_lemma_id,
    source_lemma.headword AS source_headword,
    source_entry.form AS source_form,
    d.derived_entry_id,
    derived_lemma.id AS derived_lemma_id,
    derived_lemma.headword AS derived_headword,
    derived_entry.form AS derived_form
FROM entry_derivations d
JOIN lexical_entries source_entry ON source_entry.id = d.source_entry_id
JOIN lemmas source_lemma ON source_lemma.id = source_entry.lemma_id
JOIN lexical_entries derived_entry ON derived_entry.id = d.derived_entry_id
JOIN lemmas derived_lemma ON derived_lemma.id = derived_entry.lemma_id;

CREATE OR REPLACE VIEW data_quality_issues AS
SELECT 'missing_meaning' AS issue_type,
       s.id::TEXT AS record_id, le.form AS value,
       'Sense has no meaning' AS description
FROM senses s
JOIN lexical_entries le ON le.id = s.lexical_entry_id
WHERE s.meaning IS NULL OR btrim(s.meaning) = ''

UNION ALL

SELECT 'missing_example' AS issue_type,
       s.id::TEXT, le.form,
       'Sense has no example'
FROM senses s
JOIN lexical_entries le ON le.id = s.lexical_entry_id
LEFT JOIN examples e ON e.sense_id = s.id
WHERE e.id IS NULL

UNION ALL

SELECT 'missing_derivation_relation' AS issue_type,
       le.id::TEXT, le.form,
       'Entry is marked derived but has no derivation relationship'
FROM lexical_entries le
WHERE le.relation_type = 'derived'
  AND NOT EXISTS (
      SELECT 1 FROM entry_derivations d WHERE d.derived_entry_id = le.id
  );