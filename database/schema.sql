--
-- PostgreSQL database dump
--

\restrict tundutaHayAfym0NeRKUGy1LxR4Yrr9j6lYC34ugV4OrVb7QaDOvD1RhodxIpdW

-- Dumped from database version 18.2
-- Dumped by pg_dump version 18.2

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

--
-- Name: pgcrypto; Type: EXTENSION; Schema: -; Owner: -
--

CREATE EXTENSION IF NOT EXISTS pgcrypto WITH SCHEMA public;


--
-- Name: EXTENSION pgcrypto; Type: COMMENT; Schema: -; Owner: -
--

COMMENT ON EXTENSION pgcrypto IS 'cryptographic functions';


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: rekap_absensi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rekap_absensi (
    id_rekap integer CONSTRAINT absensi_id_absensi_not_null NOT NULL,
    nim_mahasiswa integer CONSTRAINT absensi_nim_mahasiswa_not_null NOT NULL,
    id_pertemuan character varying CONSTRAINT absensi_id_pengampu_not_null NOT NULL,
    waktu_hadir timestamp without time zone CONSTRAINT absensi_tgl_create_not_null NOT NULL,
    tgl_update timestamp without time zone DEFAULT now() CONSTRAINT absensi_tgl_update_not_null NOT NULL,
    status_kehadiran character varying(10),
    CONSTRAINT rekap_absensi_status_kehadiran_check CHECK (((status_kehadiran)::text = ANY ((ARRAY['hadir'::character varying, 'izin'::character varying, 'sakit'::character varying, 'alpha'::character varying])::text[])))
);


--
-- Name: absensi_id_absensi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.absensi_id_absensi_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: absensi_id_absensi_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.absensi_id_absensi_seq OWNED BY public.rekap_absensi.id_rekap;


--
-- Name: akademik; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.akademik (
    id_akademik integer NOT NULL,
    id_personal integer,
    nip character varying,
    jabatan character varying,
    status boolean
);


--
-- Name: akademik_id_akademik_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.akademik_id_akademik_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: akademik_id_akademik_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.akademik_id_akademik_seq OWNED BY public.akademik.id_akademik;


--
-- Name: akun_pengguna; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.akun_pengguna (
    id_akun integer NOT NULL,
    email character varying,
    password character varying NOT NULL,
    id_personal integer,
    status_akun character varying DEFAULT 'aktif'::character varying NOT NULL
);


--
-- Name: akun_pengguna_id_akun_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.akun_pengguna_id_akun_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: akun_pengguna_id_akun_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.akun_pengguna_id_akun_seq OWNED BY public.akun_pengguna.id_akun;


--
-- Name: dosen; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dosen (
    id_dosen character varying NOT NULL,
    id_personal integer,
    bidang_keahlian character varying,
    nidn character varying,
    status boolean
);


--
-- Name: fakultas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.fakultas (
    id_fakultas character varying NOT NULL,
    nama_fakultas character varying NOT NULL,
    id_prodi character varying,
    tgl_create timestamp without time zone,
    tgl_upadate timestamp without time zone,
    status boolean
);


--
-- Name: jadwal_kuliah; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jadwal_kuliah (
    id_jadwal integer NOT NULL,
    id_pengampu character varying NOT NULL,
    hari character varying(20) NOT NULL,
    jam_mulai time without time zone NOT NULL,
    jam_selesai time without time zone NOT NULL,
    ruang character varying(30) NOT NULL,
    kelas character varying(20) NOT NULL
);


--
-- Name: jadwal_kuliah_id_jadwal_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jadwal_kuliah_id_jadwal_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jadwal_kuliah_id_jadwal_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jadwal_kuliah_id_jadwal_seq OWNED BY public.jadwal_kuliah.id_jadwal;


--
-- Name: mahasiswa; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.mahasiswa (
    nim_mahasiswa integer NOT NULL,
    face_template character varying DEFAULT ''::character varying NOT NULL,
    foto_wajah character varying DEFAULT ''::character varying NOT NULL,
    id_fakultas character varying NOT NULL,
    "angkatan " integer,
    semester integer,
    id_personal integer,
    status boolean DEFAULT true NOT NULL
);


--
-- Name: mata_kuliah; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.mata_kuliah (
    id_matkul character varying NOT NULL,
    nama_matkul character varying NOT NULL,
    semester smallint NOT NULL,
    sks smallint NOT NULL,
    tgl_create timestamp without time zone NOT NULL,
    tgl_update timestamp without time zone NOT NULL,
    status boolean NOT NULL
);


--
-- Name: pengajuan_izin; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengajuan_izin (
    id_izin integer NOT NULL,
    nim_mahasiswa integer NOT NULL,
    id_pertemuan character varying NOT NULL,
    alasan_izin character varying DEFAULT ''::character varying,
    file_pendukung character varying DEFAULT ''::character varying,
    status character varying DEFAULT 'menunggu'::character varying NOT NULL,
    jenis character varying DEFAULT 'izin'::character varying NOT NULL,
    keterangan character varying,
    tgl_ajuan timestamp without time zone DEFAULT now() NOT NULL
);


--
-- Name: pengajuan_izin_id_izin_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.pengajuan_izin_id_izin_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: pengajuan_izin_id_izin_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.pengajuan_izin_id_izin_seq OWNED BY public.pengajuan_izin.id_izin;


--
-- Name: pengampu; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pengampu (
    id_pengampu character varying NOT NULL,
    status_pengampu boolean NOT NULL,
    id_dosen character varying NOT NULL,
    id_matkul character varying NOT NULL,
    id_periode character varying,
    status boolean
);


--
-- Name: peran; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.peran (
    id_peran integer NOT NULL,
    peran character varying NOT NULL
);


--
-- Name: peran_id_peran_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.peran_id_peran_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: peran_id_peran_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.peran_id_peran_seq OWNED BY public.peran.id_peran;


--
-- Name: peran_pengguna; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.peran_pengguna (
    id_peran_pengguna integer CONSTRAINT peran_pengguna_id_pengguna_not_null NOT NULL,
    id_peran integer NOT NULL,
    id_personal integer NOT NULL
);


--
-- Name: peran_pengguna_id_pengguna_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.peran_pengguna_id_pengguna_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: peran_pengguna_id_pengguna_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.peran_pengguna_id_pengguna_seq OWNED BY public.peran_pengguna.id_peran_pengguna;


--
-- Name: periode; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.periode (
    id_periode character varying NOT NULL,
    tahun_ajaran character varying NOT NULL,
    semester character varying NOT NULL
);


--
-- Name: personal; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.personal (
    id_personal integer NOT NULL,
    nama_personal character varying NOT NULL,
    alamat character varying,
    no_hp character varying
);


--
-- Name: personal_id_personal_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.personal_id_personal_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: personal_id_personal_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.personal_id_personal_seq OWNED BY public.personal.id_personal;


--
-- Name: pertemuan_kuliah; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.pertemuan_kuliah (
    id_pertemuan character varying CONSTRAINT pertemuan_kuliah_id_petemuan_not_null NOT NULL,
    tanggal_pertemuan date CONSTRAINT pertemuan_kuliah_tanggal_not_null NOT NULL,
    jam_mulai time without time zone NOT NULL,
    jam_selesai time without time zone NOT NULL,
    kode_ruangan character varying NOT NULL,
    id_pengampu character varying NOT NULL,
    tgl_create timestamp without time zone NOT NULL,
    tgl_update timestamp without time zone NOT NULL,
    status boolean NOT NULL
);


--
-- Name: peserta_kuliah; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.peserta_kuliah (
    id_peserta integer NOT NULL,
    nim_mahasiswa integer NOT NULL,
    id_pengampu character varying NOT NULL,
    status boolean DEFAULT true NOT NULL
);


--
-- Name: peserta_kuliah_id_peserta_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.peserta_kuliah_id_peserta_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: peserta_kuliah_id_peserta_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.peserta_kuliah_id_peserta_seq OWNED BY public.peserta_kuliah.id_peserta;


--
-- Name: prodi; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.prodi (
    id_prodi character varying NOT NULL,
    nama_prodi character varying NOT NULL,
    tgl_create timestamp without time zone,
    tgl_update timestamp without time zone,
    status boolean
);


--
-- Name: prodi_id_prodi_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.prodi_id_prodi_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: prodi_id_prodi_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.prodi_id_prodi_seq OWNED BY public.prodi.id_prodi;


--
-- Name: ruangan; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ruangan (
    kode_ruangan character varying NOT NULL,
    kapasitas smallint NOT NULL,
    jenis_ruangan character varying NOT NULL,
    tgl_create timestamp without time zone NOT NULL,
    tgl_update timestamp without time zone NOT NULL,
    status boolean NOT NULL
);


--
-- Name: akademik id_akademik; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.akademik ALTER COLUMN id_akademik SET DEFAULT nextval('public.akademik_id_akademik_seq'::regclass);


--
-- Name: akun_pengguna id_akun; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.akun_pengguna ALTER COLUMN id_akun SET DEFAULT nextval('public.akun_pengguna_id_akun_seq'::regclass);


--
-- Name: jadwal_kuliah id_jadwal; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_kuliah ALTER COLUMN id_jadwal SET DEFAULT nextval('public.jadwal_kuliah_id_jadwal_seq'::regclass);


--
-- Name: pengajuan_izin id_izin; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengajuan_izin ALTER COLUMN id_izin SET DEFAULT nextval('public.pengajuan_izin_id_izin_seq'::regclass);


--
-- Name: peran id_peran; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peran ALTER COLUMN id_peran SET DEFAULT nextval('public.peran_id_peran_seq'::regclass);


--
-- Name: peran_pengguna id_peran_pengguna; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peran_pengguna ALTER COLUMN id_peran_pengguna SET DEFAULT nextval('public.peran_pengguna_id_pengguna_seq'::regclass);


--
-- Name: personal id_personal; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal ALTER COLUMN id_personal SET DEFAULT nextval('public.personal_id_personal_seq'::regclass);


--
-- Name: peserta_kuliah id_peserta; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peserta_kuliah ALTER COLUMN id_peserta SET DEFAULT nextval('public.peserta_kuliah_id_peserta_seq'::regclass);


--
-- Name: rekap_absensi id_rekap; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rekap_absensi ALTER COLUMN id_rekap SET DEFAULT nextval('public.absensi_id_absensi_seq'::regclass);


--
-- Name: rekap_absensi absensi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rekap_absensi
    ADD CONSTRAINT absensi_pkey PRIMARY KEY (id_rekap);


--
-- Name: akademik akademik_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.akademik
    ADD CONSTRAINT akademik_pkey PRIMARY KEY (id_akademik);


--
-- Name: akun_pengguna akun_pengguna_id_personal_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.akun_pengguna
    ADD CONSTRAINT akun_pengguna_id_personal_key UNIQUE (id_personal);


--
-- Name: akun_pengguna akun_pengguna_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.akun_pengguna
    ADD CONSTRAINT akun_pengguna_pkey PRIMARY KEY (id_akun);


--
-- Name: dosen dosen_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dosen
    ADD CONSTRAINT dosen_pkey PRIMARY KEY (id_dosen);


--
-- Name: fakultas fakultas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fakultas
    ADD CONSTRAINT fakultas_pkey PRIMARY KEY (id_fakultas);


--
-- Name: jadwal_kuliah jadwal_kuliah_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_kuliah
    ADD CONSTRAINT jadwal_kuliah_pkey PRIMARY KEY (id_jadwal);


--
-- Name: mahasiswa mahasiswa_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mahasiswa
    ADD CONSTRAINT mahasiswa_pkey PRIMARY KEY (nim_mahasiswa);


--
-- Name: mata_kuliah mata_kuliah_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mata_kuliah
    ADD CONSTRAINT mata_kuliah_pkey PRIMARY KEY (id_matkul);


--
-- Name: pengajuan_izin pengajuan_izin_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengajuan_izin
    ADD CONSTRAINT pengajuan_izin_pkey PRIMARY KEY (id_izin);


--
-- Name: pengampu pengampu_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT pengampu_pkey PRIMARY KEY (id_pengampu);


--
-- Name: peran_pengguna peran_pengguna_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peran_pengguna
    ADD CONSTRAINT peran_pengguna_pkey PRIMARY KEY (id_peran_pengguna);


--
-- Name: peran peran_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peran
    ADD CONSTRAINT peran_pkey PRIMARY KEY (id_peran);


--
-- Name: periode periode_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.periode
    ADD CONSTRAINT periode_pkey PRIMARY KEY (id_periode);


--
-- Name: personal personal_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.personal
    ADD CONSTRAINT personal_pkey PRIMARY KEY (id_personal);


--
-- Name: pertemuan_kuliah pertemuan_kuliah_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pertemuan_kuliah
    ADD CONSTRAINT pertemuan_kuliah_pkey PRIMARY KEY (id_pertemuan);


--
-- Name: peserta_kuliah peserta_kuliah_nim_pengampu_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peserta_kuliah
    ADD CONSTRAINT peserta_kuliah_nim_pengampu_key UNIQUE (nim_mahasiswa, id_pengampu);


--
-- Name: peserta_kuliah peserta_kuliah_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peserta_kuliah
    ADD CONSTRAINT peserta_kuliah_pkey PRIMARY KEY (id_peserta);


--
-- Name: prodi prodi_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.prodi
    ADD CONSTRAINT prodi_pkey PRIMARY KEY (id_prodi);


--
-- Name: rekap_absensi rekap_absensi_nim_mahasiswa_id_pertemuan_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rekap_absensi
    ADD CONSTRAINT rekap_absensi_nim_mahasiswa_id_pertemuan_key UNIQUE (nim_mahasiswa, id_pertemuan);


--
-- Name: ruangan ruangan_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ruangan
    ADD CONSTRAINT ruangan_pkey PRIMARY KEY (kode_ruangan);


--
-- Name: rekap_absensi absensi_id_pertemuan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rekap_absensi
    ADD CONSTRAINT absensi_id_pertemuan_fkey FOREIGN KEY (id_pertemuan) REFERENCES public.pertemuan_kuliah(id_pertemuan) NOT VALID;


--
-- Name: rekap_absensi absensi_nim_mahasiswa_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rekap_absensi
    ADD CONSTRAINT absensi_nim_mahasiswa_fkey FOREIGN KEY (nim_mahasiswa) REFERENCES public.mahasiswa(nim_mahasiswa) NOT VALID;


--
-- Name: akun_pengguna akun_pengguna_id_personal_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.akun_pengguna
    ADD CONSTRAINT akun_pengguna_id_personal_fkey FOREIGN KEY (id_personal) REFERENCES public.personal(id_personal);


--
-- Name: dosen dosen_id_personal_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dosen
    ADD CONSTRAINT dosen_id_personal_fkey FOREIGN KEY (id_personal) REFERENCES public.personal(id_personal) NOT VALID;


--
-- Name: fakultas fakultas_id_prodi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.fakultas
    ADD CONSTRAINT fakultas_id_prodi_fkey FOREIGN KEY (id_prodi) REFERENCES public.prodi(id_prodi) NOT VALID;


--
-- Name: jadwal_kuliah jadwal_kuliah_id_pengampu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jadwal_kuliah
    ADD CONSTRAINT jadwal_kuliah_id_pengampu_fkey FOREIGN KEY (id_pengampu) REFERENCES public.pengampu(id_pengampu) ON DELETE CASCADE;


--
-- Name: mahasiswa mahasiswa_id_fakultas_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mahasiswa
    ADD CONSTRAINT mahasiswa_id_fakultas_fkey FOREIGN KEY (id_fakultas) REFERENCES public.fakultas(id_fakultas) NOT VALID;


--
-- Name: mahasiswa mahasiswa_nim_mahasiswa_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.mahasiswa
    ADD CONSTRAINT mahasiswa_nim_mahasiswa_fkey FOREIGN KEY (nim_mahasiswa) REFERENCES public.mahasiswa(nim_mahasiswa) NOT VALID;


--
-- Name: pengajuan_izin pengajuan_izin_id_pertemuan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengajuan_izin
    ADD CONSTRAINT pengajuan_izin_id_pertemuan_fkey FOREIGN KEY (id_pertemuan) REFERENCES public.pertemuan_kuliah(id_pertemuan) NOT VALID;


--
-- Name: pengajuan_izin pengajuan_izin_nim_mahasiswa_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengajuan_izin
    ADD CONSTRAINT pengajuan_izin_nim_mahasiswa_fkey FOREIGN KEY (nim_mahasiswa) REFERENCES public.mahasiswa(nim_mahasiswa) NOT VALID;


--
-- Name: pengampu pengampu_id_dosen_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT pengampu_id_dosen_fkey FOREIGN KEY (id_dosen) REFERENCES public.dosen(id_dosen) NOT VALID;


--
-- Name: pengampu pengampu_id_matkul_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT pengampu_id_matkul_fkey FOREIGN KEY (id_matkul) REFERENCES public.mata_kuliah(id_matkul) NOT VALID;


--
-- Name: pengampu pengampu_id_periode_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pengampu
    ADD CONSTRAINT pengampu_id_periode_fkey FOREIGN KEY (id_periode) REFERENCES public.periode(id_periode) NOT VALID;


--
-- Name: peran_pengguna peran_pengguna_id_peran_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peran_pengguna
    ADD CONSTRAINT peran_pengguna_id_peran_fkey FOREIGN KEY (id_peran) REFERENCES public.peran(id_peran) NOT VALID;


--
-- Name: peran_pengguna peran_pengguna_id_personal_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.peran_pengguna
    ADD CONSTRAINT peran_pengguna_id_personal_fkey FOREIGN KEY (id_personal) REFERENCES public.personal(id_personal) NOT VALID;


--
-- Name: pertemuan_kuliah pertemuan_kuliah_id_pengampu_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pertemuan_kuliah
    ADD CONSTRAINT pertemuan_kuliah_id_pengampu_fkey FOREIGN KEY (id_pengampu) REFERENCES public.pengampu(id_pengampu) NOT VALID;


--
-- Name: pertemuan_kuliah pertemuan_kuliah_kode_ruangan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.pertemuan_kuliah
    ADD CONSTRAINT pertemuan_kuliah_kode_ruangan_fkey FOREIGN KEY (kode_ruangan) REFERENCES public.ruangan(kode_ruangan) NOT VALID;


--
-- Name: rekap_absensi rekap_absensi_id_pertemuan_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rekap_absensi
    ADD CONSTRAINT rekap_absensi_id_pertemuan_fkey FOREIGN KEY (id_pertemuan) REFERENCES public.pertemuan_kuliah(id_pertemuan);


--
-- PostgreSQL database dump complete
--

\unrestrict tundutaHayAfym0NeRKUGy1LxR4Yrr9j6lYC34ugV4OrVb7QaDOvD1RhodxIpdW

