--
-- PostgreSQL database dump
--

\restrict pYWIjWbcEubBkYlYqZyAbnOWQkjqfuXM9PX4biLCuOvtSpsZ8WUYFKclQfopQh8

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: admin_users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.admin_users (
    id bigint NOT NULL,
    username character varying(80) NOT NULL,
    password_hash text NOT NULL,
    created_at timestamp with time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: admin_users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.admin_users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: admin_users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.admin_users_id_seq OWNED BY public.admin_users.id;


--
-- Name: contoh; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.contoh (
    id_contoh integer NOT NULL,
    id_kandidat character varying(20),
    contoh_cirebon text,
    terjemahan_contoh text,
    status_contoh character varying(50)
);


--
-- Name: contoh_id_contoh_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.contoh_id_contoh_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: contoh_id_contoh_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.contoh_id_contoh_seq OWNED BY public.contoh.id_contoh;


--
-- Name: kosakata; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.kosakata (
    id_kandidat character varying(20) NOT NULL,
    id_tema integer,
    konsep_indonesia character varying(255),
    lema_cirebon character varying(255),
    makna text,
    headword_asal character varying(255),
    relation character varying(100),
    catatan text,
    qc_score numeric(5,2),
    qc_status_detail character varying(50)
);


--
-- Name: staging_csv; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.staging_csv (
    id_kandidat text,
    tema text,
    konsep_indonesia text,
    lema_cirebon text,
    makna_dari_csv text,
    contoh_cirebon text,
    terjemahan_contoh text,
    headword_asal text,
    relation text,
    status_seleksi text,
    status_validasi_bahasa text,
    status_contoh text,
    catatan text,
    qc_score numeric(5,2),
    qc_status_detail text
);


--
-- Name: tema; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.tema (
    id_tema integer NOT NULL,
    nama_tema character varying(100) NOT NULL
);


--
-- Name: tema_id_tema_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.tema_id_tema_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: tema_id_tema_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.tema_id_tema_seq OWNED BY public.tema.id_tema;


--
-- Name: validasi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.validasi (
    id_validasi integer NOT NULL,
    id_kandidat character varying(20),
    status_seleksi character varying(50),
    status_validasi_bahasa character varying(50)
);


--
-- Name: v_kamus; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_kamus AS
 SELECT k.id_kandidat,
    k.konsep_indonesia,
    k.lema_cirebon,
    k.makna,
    k.headword_asal,
    k.relation,
    k.qc_score,
    k.qc_status_detail,
    t.nama_tema,
    c.contoh_cirebon,
    c.terjemahan_contoh,
    c.status_contoh,
    v.status_seleksi,
    v.status_validasi_bahasa
   FROM (((public.kosakata k
     LEFT JOIN public.tema t ON ((t.id_tema = k.id_tema)))
     LEFT JOIN public.contoh c ON (((c.id_kandidat)::text = (k.id_kandidat)::text)))
     LEFT JOIN public.validasi v ON (((v.id_kandidat)::text = (k.id_kandidat)::text)));


--
-- Name: validasi_id_validasi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.validasi_id_validasi_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: validasi_id_validasi_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.validasi_id_validasi_seq OWNED BY public.validasi.id_validasi;


--
-- Name: admin_users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_users ALTER COLUMN id SET DEFAULT nextval('public.admin_users_id_seq'::regclass);


--
-- Name: contoh id_contoh; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.contoh ALTER COLUMN id_contoh SET DEFAULT nextval('public.contoh_id_contoh_seq'::regclass);


--
-- Name: tema id_tema; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tema ALTER COLUMN id_tema SET DEFAULT nextval('public.tema_id_tema_seq'::regclass);


--
-- Name: validasi id_validasi; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.validasi ALTER COLUMN id_validasi SET DEFAULT nextval('public.validasi_id_validasi_seq'::regclass);


--
-- Name: admin_users admin_users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_users
    ADD CONSTRAINT admin_users_pkey PRIMARY KEY (id);


--
-- Name: admin_users admin_users_username_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.admin_users
    ADD CONSTRAINT admin_users_username_key UNIQUE (username);


--
-- Name: contoh contoh_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.contoh
    ADD CONSTRAINT contoh_pkey PRIMARY KEY (id_contoh);


--
-- Name: kosakata kosakata_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kosakata
    ADD CONSTRAINT kosakata_pkey PRIMARY KEY (id_kandidat);


--
-- Name: tema tema_nama_tema_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tema
    ADD CONSTRAINT tema_nama_tema_key UNIQUE (nama_tema);


--
-- Name: tema tema_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.tema
    ADD CONSTRAINT tema_pkey PRIMARY KEY (id_tema);


--
-- Name: validasi validasi_id_kandidat_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.validasi
    ADD CONSTRAINT validasi_id_kandidat_key UNIQUE (id_kandidat);


--
-- Name: validasi validasi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.validasi
    ADD CONSTRAINT validasi_pkey PRIMARY KEY (id_validasi);


--
-- Name: idx_contoh_kandidat; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_contoh_kandidat ON public.contoh USING btree (id_kandidat);


--
-- Name: idx_kosakata_konsep; Type: INDEX; Schema: public; Owner: -
--

CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE INDEX idx_kosakata_konsep ON public.kosakata USING btree (lower((konsep_indonesia)::text));


--
-- Name: idx_kosakata_lema; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kosakata_lema ON public.kosakata USING btree (lower((lema_cirebon)::text));


--
-- Name: idx_kosakata_tema; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kosakata_tema ON public.kosakata USING btree (id_tema);

--
-- Name: idx_kosakata_konsep_trgm; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kosakata_konsep_trgm ON public.kosakata USING gin (konsep_indonesia gin_trgm_ops);

--
-- Name: idx_kosakata_lema_trgm; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kosakata_lema_trgm ON public.kosakata USING gin (lema_cirebon gin_trgm_ops);

--
-- Name: idx_kosakata_makna_trgm; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kosakata_makna_trgm ON public.kosakata USING gin (makna gin_trgm_ops);

--
-- Name: idx_kosakata_headword_trgm; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX idx_kosakata_headword_trgm ON public.kosakata USING gin (headword_asal gin_trgm_ops);


--
-- Name: contoh contoh_id_kandidat_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.contoh
    ADD CONSTRAINT contoh_id_kandidat_fkey FOREIGN KEY (id_kandidat) REFERENCES public.kosakata(id_kandidat);


--
-- Name: kosakata kosakata_id_tema_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.kosakata
    ADD CONSTRAINT kosakata_id_tema_fkey FOREIGN KEY (id_tema) REFERENCES public.tema(id_tema);


--
-- Name: validasi validasi_id_kandidat_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.validasi
    ADD CONSTRAINT validasi_id_kandidat_fkey FOREIGN KEY (id_kandidat) REFERENCES public.kosakata(id_kandidat);


--
-- PostgreSQL database dump complete
--

\unrestrict pYWIjWbcEubBkYlYqZyAbnOWQkjqfuXM9PX4biLCuOvtSpsZ8WUYFKclQfopQh8

