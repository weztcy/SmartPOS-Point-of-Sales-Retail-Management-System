import { useEffect, useRef, useState, ReactNode, FormEvent } from "react";
import {
  X,
  LoaderCircle,
  Search,
  ChevronLeft,
  ChevronRight,
  PackageOpen,
  AlertCircle,
} from "lucide-react";
import { Row } from "../lib/api";
export function Modal({
  title,
  children,
  onClose,
  wide = false,
}: {
  title: string;
  children: ReactNode;
  onClose: () => void;
  wide?: boolean;
}) {
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const el = document.activeElement as HTMLElement;
    const old = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    const key = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      if (e.key === "Tab") {
        const nodes = ref.current?.querySelectorAll<HTMLElement>(
          "button,input,select,textarea,a[href]",
        );
        if (!nodes?.length) return;
        const first = nodes[0],
          last = nodes[nodes.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    };
    document.addEventListener("keydown", key);
    ref.current?.focus();
    return () => {
      document.body.style.overflow = old;
      document.removeEventListener("keydown", key);
      el?.focus();
    };
  }, [onClose]);
  return (
    <div
      className="modal-shade"
      onMouseDown={(e) => {
        if (e.target === e.currentTarget) onClose();
      }}
    >
      <div
        ref={ref}
        tabIndex={-1}
        role="dialog"
        aria-modal="true"
        aria-label={title}
        className={"pos-modal " + (wide ? "wide" : "")}
      >
        <header>
          <h2>{title}</h2>
          <button className="icon-button" onClick={onClose} aria-label="Tutup">
            <X size={20} />
          </button>
        </header>
        {children}
      </div>
    </div>
  );
}
export function Status({ value }: { value: string | boolean | number }) {
  const names: Row = {
    paid: "Lunas",
    partial_return: "Retur sebagian",
    returned: "Diretur",
    void: "Dibatalkan",
    posted: "Diterima",
    draft: "Draft",
    shipped: "Dalam pengiriman",
    received: "Diterima",
    true: "Aktif",
    false: "Nonaktif",
  };
  return (
    <span
      className={
        "status " +
        (value === "void" || value === false
          ? "muted"
          : value === "draft" ||
              value === "partial_return" ||
              value === "shipped"
            ? "warning"
            : "success")
      }
    >
      <i />
      {names[String(value)] ?? value}
    </span>
  );
}
export function Loading() {
  return (
    <div className="loading-state">
      <LoaderCircle className="spin" size={22} /> Memuat data…
    </div>
  );
}
export function Empty({
  text = "Belum ada data untuk ditampilkan.",
}: {
  text?: string;
}) {
  return (
    <div className="empty-state">
      <PackageOpen size={34} />
      <strong>{text}</strong>
      <span>Coba ubah pencarian atau tambahkan data baru.</span>
    </div>
  );
}
export function ErrorBox({ message }: { message: string }) {
  return message ? (
    <div className="error-box" role="alert">
      <AlertCircle size={18} />
      {message}
    </div>
  ) : null;
}
export function SearchBox({
  value,
  onChange,
  placeholder = "Cari data…",
  onEnter,
}: {
  value: string;
  onChange: (v: string) => void;
  placeholder?: string;
  onEnter?: () => void;
}) {
  return (
    <div className="search-box">
      <Search size={17} />
      <input
        aria-label={placeholder}
        placeholder={placeholder}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        onKeyDown={(e) => {
          if (e.key === "Enter") {
            e.preventDefault();
            onEnter?.();
          }
        }}
      />
      <kbd>⌕</kbd>
    </div>
  );
}
export function Pagination({
  data,
  onPage,
}: {
  data: Row | null;
  onPage: (n: number) => void;
}) {
  if (!data || !data.total) return null;
  return (
    <div className="pagination-bar">
      <span>
        Menampilkan {data.from}–{data.to} dari {data.total} data
      </span>
      <div>
        <button
          aria-label="Halaman sebelumnya"
          className="icon-button"
          disabled={data.current_page === 1}
          onClick={() => onPage(data.current_page - 1)}
        >
          <ChevronLeft size={17} />
        </button>
        <span>
          {data.current_page} / {data.last_page}
        </span>
        <button
          aria-label="Halaman berikutnya"
          className="icon-button"
          disabled={data.current_page === data.last_page}
          onClick={() => onPage(data.current_page + 1)}
        >
          <ChevronRight size={17} />
        </button>
      </div>
    </div>
  );
}
export type Field = {
  key: string;
  label: string;
  type?: string;
  required?: boolean;
  options?: { value: string | number; label: string }[];
  min?: number;
  max?: number;
  help?: string;
};
export function DataForm({
  fields,
  initial,
  onSave,
  onClose,
  submit = "Simpan data",
}: {
  fields: Field[];
  initial: Row;
  onSave: (d: Row) => Promise<void>;
  onClose: () => void;
  submit?: string;
}) {
  const [values, setValues] = useState<Row>(initial);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  async function save(e: FormEvent) {
    e.preventDefault();
    setBusy(true);
    setError("");
    try {
      await onSave(values);
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <form onSubmit={save}>
      <div className="form-grid">
        {fields.map((f) => (
          <label key={f.key} className={f.type === "textarea" ? "full" : ""}>
            {f.label}
            {f.required && <span className="required"> *</span>}
            {f.type === "select" ? (
              <select
                className="form-select"
                required={f.required}
                value={String(values[f.key] ?? "")}
                onChange={(e) =>
                  setValues({ ...values, [f.key]: e.target.value })
                }
              >
                {!f.required && <option value="">Tidak dipilih</option>}
                {f.options?.map((o) => (
                  <option value={o.value} key={o.value}>
                    {o.label}
                  </option>
                ))}
              </select>
            ) : f.type === "checkbox" ? (
              <input
                className="form-check-input d-block"
                type="checkbox"
                checked={Boolean(values[f.key])}
                onChange={(e) =>
                  setValues({ ...values, [f.key]: e.target.checked })
                }
              />
            ) : f.type === "textarea" ? (
              <textarea
                className="form-control"
                rows={3}
                value={values[f.key] ?? ""}
                required={f.required}
                onChange={(e) =>
                  setValues({ ...values, [f.key]: e.target.value })
                }
              />
            ) : (
              <input
                className="form-control"
                type={f.type || "text"}
                value={values[f.key] ?? ""}
                min={f.min}
                max={f.max}
                required={f.required}
                onChange={(e) =>
                  setValues({
                    ...values,
                    [f.key]:
                      f.type === "number"
                        ? Number(e.target.value)
                        : e.target.value,
                  })
                }
              />
            )}{" "}
            {f.help && <small>{f.help}</small>}
          </label>
        ))}
      </div>
      <ErrorBox message={error} />
      <footer className="modal-actions">
        <button
          type="button"
          className="btn btn-light"
          onClick={onClose}
          disabled={busy}
        >
          Batal
        </button>
        <button className="btn btn-primary" disabled={busy}>
          {busy ? (
            <>
              <LoaderCircle size={16} className="spin" /> Menyimpan…
            </>
          ) : (
            submit
          )}
        </button>
      </footer>
    </form>
  );
}
