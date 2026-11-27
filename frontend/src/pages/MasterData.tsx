import { useRef, useState } from "react";
import {
  Plus,
  Pencil,
  Download,
  Upload,
  ArrowUpRight,
  Package,
  Users,
  Store,
  Tags,
} from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import {
  Row,
  send,
  query,
  money,
  dateTime,
  downloadCsv,
  api,
} from "../lib/api";
import { parseCsv } from "../lib/csv";
import {
  SearchBox,
  Status,
  Modal,
  DataForm,
  Field,
  ErrorBox,
  Loading,
  Empty,
  Pagination,
} from "../components/UI";
import { PageHeading } from "./Dashboard";
const metadata: Row = {
  products: {
    title: "Katalog produk",
    description: "Semua produk, harga, dan kategori dalam satu tempat.",
    singular: "produk",
    permission: "catalog.write",
  },
  categories: {
    title: "Kategori produk",
    description: "Kelompokkan katalog agar produk mudah ditemukan.",
    singular: "kategori",
    permission: "catalog.write",
  },
  suppliers: {
    title: "Pemasok",
    description: "Bangun rantai pasokan yang lebih terorganisasi.",
    singular: "pemasok",
    permission: "people.write",
  },
  customers: {
    title: "Pelanggan",
    description: "Kenali pelanggan dan riwayat belanja mereka.",
    singular: "pelanggan",
    permission: "people.write",
  },
  users: {
    title: "Tim & hak akses",
    description: "Orang yang tepat, dengan akses yang tepat.",
    singular: "pengguna",
    permission: "users.write",
  },
  branches: {
    title: "Cabang toko",
    description: "Kelola setiap lokasi bisnis dari satu workspace.",
    singular: "cabang",
    permission: "branches.write",
  },
};
export default function MasterData({ entity }: { entity: string }) {
  const { branch, branches, user, can, toast, refresh } = useWorkspace();
  const [tab, setTab] = useState(entity);
  const table = entity === "products" ? tab : entity;
  const meta = metadata[table];
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState("");
  const [active, setActive] = useState("");
  const [page, setPage] = useState(1);
  const [edit, setEdit] = useState<Row | null>(null);
  const [history, setHistory] = useState<Row | null>(null);
  const [importing, setImporting] = useState(false);
  const [importResult, setImportResult] = useState<Row | null>(null);
  const input = useRef<HTMLInputElement>(null);
  const { data, error, loading } = useResource(
    "/" +
      table +
      query({
        branch_id: branch,
        search,
        category_id: category,
        active,
        page,
        per_page: 25,
      }),
  );
  const { data: categories } = useResource("/categories?per_page=200");
  const { data: customerSales } = useResource(
    history ? `/customers/${history.id}/history` : null,
  );
  const writable =
    can(meta.permission) || (table === "customers" && can("customers.write"));
  const fields: Field[] =
    table === "products"
      ? [
          { key: "name", label: "Nama produk", required: true },
          { key: "sku", label: "SKU unik", required: true },
          {
            key: "category_id",
            label: "Kategori",
            type: "select",
            required: true,
            options: categories?.data.map((c: Row) => ({
              value: c.id,
              label: c.name,
            })),
          },
          { key: "unit", label: "Satuan", required: true },
          {
            key: "price",
            label: "Harga jual (Rp)",
            type: "number",
            required: true,
            min: 0,
          },
          {
            key: "cost",
            label: "Harga beli awal (Rp)",
            type: "number",
            required: true,
            min: 0,
            help: "HPP stok berjalan mengikuti penerimaan barang.",
          },
          {
            key: "min_stock",
            label: "Stok minimum",
            type: "number",
            min: 0,
            required: true,
          },
          {
            key: "barcodes_text",
            label: "Barcode",
            help: "Pisahkan beberapa barcode dengan koma.",
          },
          { key: "emoji", label: "Ikon produk" },
          { key: "variant", label: "Varian / ukuran" },
          { key: "image_url", label: "URL gambar", type: "url" },
          { key: "active", label: "Produk aktif", type: "checkbox" },
          { key: "description", label: "Deskripsi", type: "textarea" },
        ]
      : table === "categories"
        ? [
            { key: "name", label: "Nama kategori", required: true },
            { key: "active", label: "Kategori aktif", type: "checkbox" },
          ]
        : table === "users"
          ? [
              { key: "name", label: "Nama lengkap", required: true },
              { key: "email", label: "Email", type: "email", required: true },
              {
                key: "password",
                label: edit?.id ? "Kata sandi baru (opsional)" : "Kata sandi",
                type: "password",
                required: !edit?.id,
                help: "Minimal 10 karakter.",
              },
              {
                key: "role",
                label: "Peran",
                type: "select",
                required: true,
                options: (user.role === "owner"
                  ? [
                      "owner",
                      "admin",
                      "manager",
                      "cashier",
                      "inventory",
                      "auditor",
                    ]
                  : ["manager", "cashier", "inventory", "auditor"]
                ).map((r) => ({ value: r, label: r })),
              },
              {
                key: "branch_text",
                label: "ID cabang yang ditugaskan",
                required: true,
                help:
                  branches.map((b) => `${b.id}: ${b.name}`).join(" · ") +
                  " — pisahkan dengan koma.",
              },
              { key: "active", label: "Akun aktif", type: "checkbox" },
            ]
          : table === "branches"
            ? [
                { key: "name", label: "Nama cabang", required: true },
                { key: "code", label: "Kode unik", required: true },
                {
                  key: "address",
                  label: "Alamat",
                  type: "textarea",
                  required: true,
                },
                { key: "phone", label: "Telepon" },
                {
                  key: "timezone",
                  label: "Zona waktu",
                  type: "select",
                  required: true,
                  options: [
                    "Asia/Jakarta",
                    "Asia/Makassar",
                    "Asia/Jayapura",
                    "Asia/Bangkok",
                  ].map((t) => ({ value: t, label: t })),
                },
                {
                  key: "tax_rate",
                  label: "Tarif pajak (basis points)",
                  type: "number",
                  required: true,
                  min: 0,
                  max: 10000,
                  help: "1100 = 11%. Pajak eksklusif, pembulatan Rp1 per baris.",
                },
                {
                  key: "negative_stock",
                  label: "Izinkan stok negatif",
                  type: "checkbox",
                },
                { key: "active", label: "Cabang aktif", type: "checkbox" },
              ]
            : [
                { key: "name", label: "Nama " + meta.singular, required: true },
                { key: "email", label: "Email", type: "email" },
                { key: "phone", label: "Telepon" },
                { key: "address", label: "Alamat", type: "textarea" },
                { key: "active", label: "Aktif", type: "checkbox" },
              ];
  function open(row?: Row) {
    setEdit(
      row
        ? {
            ...row,
            barcodes_text: row.barcodes?.join(", ") || "",
            branch_text: row.branch_ids?.join(", ") || "",
            active: !!row.active,
            negative_stock: !!row.negative_stock,
            password: "",
          }
        : {
            name: "",
            sku: "",
            category_id: categories?.data[0]?.id || "",
            unit: "pcs",
            price: 0,
            cost: 0,
            min_stock: 15,
            active: true,
            emoji: "📦",
            barcodes_text: "",
            description: "",
            image_url: "",
            variant: "",
            role: "cashier",
            password: "",
            branch_text: branch === "all" ? branches[0]?.id : branch,
            timezone: "Asia/Jakarta",
            tax_rate: 1100,
            negative_stock: false,
            address: "",
            code: "",
          },
    );
  }
  async function save(values: Row) {
    const body = { ...values };
    if (table === "products") {
      body.barcodes = String(body.barcodes_text || "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean);
      body.category_id = Number(body.category_id);
    }
    if (table === "users")
      body.branch_ids = String(body.branch_text)
        .split(",")
        .map((s) => Number(s.trim()));
    await send(
      "/" + table + (edit?.id ? "/" + edit.id : ""),
      body,
      edit?.id ? "PUT" : "POST",
    );
    setEdit(null);
    refresh();
    toast("Data " + meta.singular + " berhasil disimpan.");
  }
  async function exportData() {
    try {
      let all: Row[] = [];
      for (let p = 1; ; p++) {
        const d = await api(
          "/" +
            table +
            query({
              branch_id: branch,
              search,
              category_id: category,
              active,
              page: p,
              per_page: 200,
            }),
        );
        all.push(...d.data);
        if (p >= d.last_page) break;
      }
      downloadCsv(
        all.map((r) =>
          table === "products"
            ? {
                name: r.name,
                sku: r.sku,
                category_id: r.category_id,
                unit: r.unit,
                price: r.price,
                cost: r.cost ?? "",
                min_stock: r.min_stock,
                barcodes: r.barcodes.join(","),
                emoji: r.emoji,
                active: r.active ? 1 : 0,
              }
            : Object.fromEntries(
                Object.entries(r).filter(([, v]) => typeof v !== "object"),
              ),
        ),
        `SmartPOS-${table}.csv`,
      );
    } catch (e) {
      toast((e as Error).message, true);
    }
  }
  async function importFile(file: File) {
    setImporting(true);
    try {
      if (file.size > 2_000_000) throw new Error("Ukuran CSV maksimal 2MB.");
      const rows = parseCsv((await file.text()).replace(/^\uFEFF/, ""));
      const headers = rows.shift() || [];
      if (
        !["name", "sku", "category_id", "price", "cost"].every((k) =>
          headers.includes(k),
        )
      )
        throw new Error("Gunakan kolom dari template CSV produk.");
      const errors: string[] = [];
      let success = 0;
      for (let index = 0; index < rows.length; index++) {
        const row = Object.fromEntries(
          headers.map((h, i) => [h, rows[index][i] || ""]),
        );
        try {
          await send("/products", {
            ...row,
            category_id: Number(row.category_id),
            price: Number(row.price),
            cost: Number(row.cost),
            min_stock: Number(row.min_stock || 15),
            unit: row.unit || "pcs",
            barcodes: (row.barcodes || "").split(",").filter(Boolean),
            active: row.active !== "0",
            emoji: row.emoji || "📦",
          });
          success++;
        } catch (e) {
          errors.push(`Baris ${index + 2}: ${(e as Error).message}`);
        }
      }
      setImportResult({ success, errors });
      refresh();
    } catch (e) {
      toast((e as Error).message, true);
    } finally {
      setImporting(false);
      if (input.current) input.current.value = "";
    }
  }
  return (
    <>
      <PageHeading
        eyebrow="MASTER DATA"
        title={metadata[entity].title}
        description={metadata[entity].description}
      >
        <button className="btn btn-white" onClick={exportData}>
          <Download size={16} /> Ekspor CSV
        </button>
        {writable && (
          <button className="btn btn-primary" onClick={() => open()}>
            <Plus size={17} /> Tambah {meta.singular}
          </button>
        )}
      </PageHeading>
      {entity === "products" && (
        <div className="page-tabs">
          <button
            className={table === "products" ? "active" : ""}
            onClick={() => {
              setTab("products");
              setPage(1);
              setSearch("");
            }}
          >
            <Package size={17} /> Produk
          </button>
          <button
            className={table === "categories" ? "active" : ""}
            onClick={() => {
              setTab("categories");
              setPage(1);
              setSearch("");
              setCategory("");
            }}
          >
            <Tags size={17} /> Kategori
          </button>
        </div>
      )}
      <section className="panel">
        <div className="list-toolbar">
          <SearchBox
            value={search}
            onChange={(v) => {
              setSearch(v);
              setPage(1);
            }}
            placeholder={"Cari " + meta.singular + "…"}
          />
          <div className="toolbar-filters">
            {table === "products" && (
              <select
                aria-label="Filter kategori"
                className="form-select"
                value={category}
                onChange={(e) => {
                  setCategory(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">Semua kategori</option>
                {categories?.data.map((c: Row) => (
                  <option key={c.id} value={c.id}>
                    {c.name}
                  </option>
                ))}
              </select>
            )}
            <select
              aria-label="Filter status"
              className="form-select"
              value={active}
              onChange={(e) => {
                setActive(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Semua status</option>
              <option value="true">Aktif</option>
              <option value="false">Nonaktif</option>
            </select>
            {table === "products" && writable && (
              <>
                <button
                  className="btn btn-white"
                  disabled={importing}
                  onClick={() => input.current?.click()}
                >
                  <Upload size={15} />
                  {importing ? "Mengimpor…" : "Impor"}
                </button>
                <input
                  type="file"
                  ref={input}
                  accept=".csv,text/csv"
                  className="d-none"
                  onChange={(e) => {
                    if (e.target.files?.[0]) importFile(e.target.files[0]);
                  }}
                />
              </>
            )}
          </div>
        </div>
        <ErrorBox message={error} />
        {loading ? (
          <Loading />
        ) : (
          <>
            <div className="table-scroll">
              <table className="table">
                <thead>
                  <tr>
                    {(table === "products"
                      ? [
                          "PRODUK",
                          "SKU / BARCODE",
                          "KATEGORI",
                          "HARGA JUAL",
                          "STOK",
                          "STATUS",
                          "",
                        ]
                      : table === "users"
                        ? [
                            "ANGGOTA TIM",
                            "EMAIL",
                            "PERAN",
                            "CABANG",
                            "STATUS",
                            "",
                          ]
                        : table === "branches"
                          ? ["CABANG", "KODE", "ALAMAT", "PAJAK", "STATUS", ""]
                          : table === "categories"
                            ? ["KATEGORI", "STATUS", ""]
                            : ["NAMA", "KONTAK", "ALAMAT", "STATUS", ""]
                    ).map((h, i) => (
                      <th key={i}>{h}</th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {data?.data.map((r: Row) => (
                    <tr key={r.id}>
                      {table === "products" ? (
                        <>
                          <td>
                            <div className="product-cell">
                              <span
                                className={"product-emoji cat-" + r.category_id}
                              >
                                {r.emoji}
                              </span>
                              <div>
                                <strong>{r.name}</strong>
                                <small>{r.variant || r.unit}</small>
                              </div>
                            </div>
                          </td>
                          <td>
                            <span className="mono">{r.sku}</span>
                            <small>{r.barcodes[0] || "Tanpa barcode"}</small>
                          </td>
                          <td>
                            <span className="category-label">{r.category}</span>
                          </td>
                          <td>
                            <strong>{money(r.price)}</strong>
                            {can("cost.read") && (
                              <small>Beli {money(r.cost)}</small>
                            )}
                          </td>
                          <td>
                            <span
                              className={
                                r.stock <= r.min_stock
                                  ? "stock-low"
                                  : "stock-healthy"
                              }
                            >
                              {r.stock} {r.unit}
                            </span>
                          </td>
                          <td>
                            <Status value={!!r.active} />
                          </td>
                        </>
                      ) : table === "users" ? (
                        <>
                          <td>
                            <div className="product-cell">
                              <span className="avatar small-avatar">
                                {r.name
                                  .split(" ")
                                  .map((n: string) => n[0])
                                  .slice(0, 2)
                                  .join("")}
                              </span>
                              <strong>{r.name}</strong>
                            </div>
                          </td>
                          <td>{r.email}</td>
                          <td>
                            <span className="role-label">{r.role}</span>
                          </td>
                          <td>
                            {r.branch_ids
                              .map(
                                (id: number) =>
                                  branches.find((b) => b.id === id)?.code || id,
                              )
                              .join(", ")}
                          </td>
                          <td>
                            <Status value={!!r.active} />
                          </td>
                        </>
                      ) : table === "branches" ? (
                        <>
                          <td>
                            <div className="product-cell">
                              <span className="store-icon">
                                <Store size={20} />
                              </span>
                              <strong>{r.name}</strong>
                            </div>
                          </td>
                          <td className="mono">{r.code}</td>
                          <td>
                            {r.address}
                            <small>{r.timezone}</small>
                          </td>
                          <td>{r.tax_rate / 100}%</td>
                          <td>
                            <Status value={!!r.active} />
                          </td>
                        </>
                      ) : table === "categories" ? (
                        <>
                          <td>
                            <strong>{r.name}</strong>
                          </td>
                          <td>
                            <Status value={!!r.active} />
                          </td>
                        </>
                      ) : (
                        <>
                          <td>
                            <div className="product-cell">
                              <span className="avatar small-avatar">
                                {r.name
                                  .split(" ")
                                  .map((n: string) => n[0])
                                  .slice(0, 2)
                                  .join("")}
                              </span>
                              <strong>{r.name}</strong>
                            </div>
                          </td>
                          <td>
                            {r.phone || "—"}
                            <small>{r.email || "—"}</small>
                          </td>
                          <td>{r.address || "—"}</td>
                          <td>
                            <Status value={!!r.active} />
                          </td>
                        </>
                      )}
                      <td>
                        <div className="row-actions">
                          {table === "customers" && (
                            <button
                              aria-label={"Riwayat " + r.name}
                              className="icon-button"
                              onClick={() => setHistory(r)}
                            >
                              <ArrowUpRight size={17} />
                            </button>
                          )}
                          {writable && (
                            <button
                              className="icon-button"
                              aria-label={"Ubah " + r.name}
                              disabled={table === "users" && r.id === user.id}
                              onClick={() => open(r)}
                            >
                              <Pencil size={16} />
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {!data?.data.length && <Empty />}
            <Pagination data={data} onPage={setPage} />
          </>
        )}
      </section>
      {table === "products" && writable && (
        <div className="inline-hint">
          <Upload size={16} /> Impor menerima produk baru; SKU duplikat
          dilaporkan per baris.{" "}
          <button
            className="text-link"
            onClick={() =>
              downloadCsv(
                [
                  {
                    name: "Produk Baru",
                    sku: "NEW-001",
                    category_id: categories?.data[0]?.id || 1,
                    unit: "pcs",
                    price: 15000,
                    cost: 10000,
                    min_stock: 15,
                    barcodes: "8990000099999",
                    emoji: "📦",
                    active: 1,
                  },
                ],
                "template-produk.csv",
              )
            }
          >
            Unduh template CSV
          </button>
        </div>
      )}
      {edit && (
        <Modal
          title={`${edit.id ? "Ubah" : "Tambah"} ${meta.singular}`}
          onClose={() => setEdit(null)}
          wide
        >
          <DataForm
            initial={edit}
            fields={fields}
            onSave={save}
            onClose={() => setEdit(null)}
          />
        </Modal>
      )}
      {history && (
        <Modal
          title={"Riwayat " + history.name}
          onClose={() => setHistory(null)}
          wide
        >
          <div className="modal-body-content">
            <p>
              {history.email} · {history.phone}
            </p>
            {customerSales?.data.length ? (
              <table className="table">
                <thead>
                  <tr>
                    <th>Transaksi</th>
                    <th>Waktu</th>
                    <th>Total</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  {customerSales.data.map((s: Row) => (
                    <tr key={s.id}>
                      <td>{s.number}</td>
                      <td>{dateTime(s.created_at)}</td>
                      <td>{money(s.total)}</td>
                      <td>
                        <Status value={s.status} />
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            ) : (
              <Empty text="Belum ada riwayat pembelian." />
            )}
            <small>
              Menampilkan hingga 30 transaksi terbaru dalam cakupan cabang akun.
            </small>
          </div>
        </Modal>
      )}
      {importResult && (
        <Modal title="Hasil impor produk" onClose={() => setImportResult(null)}>
          <div className="modal-body-content">
            <p>
              <b>{importResult.success}</b> produk berhasil ditambahkan.{" "}
              <b>{importResult.errors.length}</b> baris ditolak.
            </p>
            {importResult.errors.map((e: string, i: number) => (
              <ErrorBox key={i} message={e} />
            ))}
            <button
              className="btn btn-primary"
              onClick={() => setImportResult(null)}
            >
              Selesai
            </button>
          </div>
        </Modal>
      )}
    </>
  );
}
