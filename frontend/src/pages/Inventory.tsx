import { useState } from "react";
import {
  Boxes,
  ArrowDownToLine,
  ArrowLeftRight,
  History,
  Plus,
  SlidersHorizontal,
  PackageCheck,
  ClipboardCheck,
  Trash2,
} from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import {
  api,
  fetchAllPages,
  send,
  query,
  money,
  dateTime,
  Row,
} from "../lib/api";
import { PageHeading } from "./Dashboard";
import {
  SearchBox,
  Pagination,
  Loading,
  ErrorBox,
  Empty,
  Modal,
  DataForm,
  Status,
} from "../components/UI";
export default function Inventory() {
  const { branch, branches, can, refresh, toast } = useWorkspace();
  const [tab, setTab] = useState("stocks");
  const [search, setSearch] = useState("");
  const [low, setLow] = useState(false);
  const [page, setPage] = useState(1);
  const [type, setType] = useState("");
  const [productFilter, setProductFilter] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [adjust, setAdjust] = useState<Row | null>(null);
  const [purchase, setPurchase] = useState(false);
  const [transfer, setTransfer] = useState(false);
  const [purchaseBranch, setPurchaseBranch] = useState(
    branch === "all" ? String(branches[0]?.id) : branch,
  );
  const [supplier, setSupplier] = useState("");
  const [purchaseStatus, setPurchaseStatus] = useState("posted");
  const [lines, setLines] = useState<Row[]>([
    { product_id: "", quantity: 1, cost: 0 },
  ]);
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);
  const [formError, setFormError] = useState("");
  const [receiptId, setReceiptId] = useState<number | null>(null);
  const [reconciliation, setReconciliation] = useState<Row | null>(null);
  const path =
    tab === "stocks"
      ? "/inventory/stocks"
      : tab === "movements"
        ? "/inventory/movements"
        : tab === "receipts"
          ? "/purchase-receipts"
          : "/inventory/transfers";
  const { data, error, loading } = useResource(
    path +
      query({
        branch_id: branch,
        search: tab === "stocks" ? search : "",
        low: tab === "stocks" ? low : undefined,
        page,
        type: tab === "movements" ? type : "",
        product_id: tab === "movements" ? productFilter : "",
        from: tab === "movements" ? from : "",
        to: tab === "movements" ? to : "",
      }),
  );
  const { data: products } = useResource("/products", fetchAllPages);
  const { data: suppliers } = useResource(
    "/suppliers?active=true",
    fetchAllPages,
  );
  const { data: receipt } = useResource(
    receiptId ? "/purchase-receipts/" + receiptId : null,
  );
  const writable = can("inventory.write");
  const tabs = [
    { id: "stocks", name: "Persediaan", icon: Boxes },
    { id: "movements", name: "Mutasi stok", icon: History },
    ...(can("cost.read")
      ? [{ id: "receipts", name: "Penerimaan", icon: ArrowDownToLine }]
      : []),
    { id: "transfers", name: "Transfer cabang", icon: ArrowLeftRight },
  ];
  async function post(path: string) {
    setBusy(true);
    try {
      await send(path, {}, "POST", crypto.randomUUID());
      refresh();
      toast("Dokumen berhasil diproses.");
    } catch (e) {
      toast((e as Error).message, true);
    } finally {
      setBusy(false);
    }
  }
  return (
    <>
      <PageHeading
        eyebrow="INVENTORY CONTROL"
        title="Persediaan yang terkendali"
        description="Stok akurat, pergerakan tercatat, operasional lebih tenang."
      >
        <button
          className="btn btn-white"
          disabled={busy}
          onClick={async () => {
            setBusy(true);
            try {
              setReconciliation(
                await api(
                  "/inventory/reconciliation" + query({ branch_id: branch }),
                ),
              );
            } catch (e) {
              toast((e as Error).message, true);
            } finally {
              setBusy(false);
            }
          }}
        >
          <ClipboardCheck size={16} /> Rekonsiliasi
        </button>
        {writable && (
          <>
            <button className="btn btn-white" onClick={() => setTransfer(true)}>
              <ArrowLeftRight size={16} /> Transfer stok
            </button>
            <button
              className="btn btn-primary"
              onClick={() => {
                setFormError("");
                setPurchase(true);
              }}
            >
              <Plus size={17} /> Terima barang
            </button>
          </>
        )}
      </PageHeading>
      {reconciliation && (
        <Modal
          title="Hasil rekonsiliasi"
          onClose={() => setReconciliation(null)}
          wide
        >
          <div className="modal-body-content">
            <div className={"notice " + (reconciliation.ok ? "" : "warning")}>
              {reconciliation.ok
                ? "Saldo, ledger stok, transaksi dan pembayaran konsisten."
                : `${reconciliation.issue_count} ketidaksesuaian ditemukan. Periksa sumber sebelum melakukan koreksi.`}
            </div>
            <p className="mt-3">
              {reconciliation.balances_checked} saldo ·{" "}
              {reconciliation.movements_checked} mutasi ·{" "}
              {reconciliation.sales_checked} penjualan ·{" "}
              {reconciliation.receipts_checked} penerimaan ·{" "}
              {reconciliation.returns_checked} retur
            </p>
            {reconciliation.issues.length > 0 && (
              <pre className="reconcile-data">
                {JSON.stringify(reconciliation.issues, null, 2)}
              </pre>
            )}
            <small>
              Pemeriksaan hanya membaca data dalam cakupan cabang Anda.
            </small>
          </div>
        </Modal>
      )}
      <div className="page-tabs">
        {tabs.map((t) => (
          <button
            key={t.id}
            className={tab === t.id ? "active" : ""}
            onClick={() => {
              setTab(t.id);
              setPage(1);
            }}
          >
            <t.icon size={17} />
            {t.name}
          </button>
        ))}
      </div>
      <section className="panel">
        <div className="list-toolbar">
          {tab === "stocks" ? (
            <>
              <SearchBox
                value={search}
                onChange={(v) => {
                  setSearch(v);
                  setPage(1);
                }}
                placeholder="Cari nama produk…"
              />
              <label className="low-toggle">
                <input
                  type="checkbox"
                  checked={low}
                  onChange={(e) => {
                    setLow(e.target.checked);
                    setPage(1);
                  }}
                />{" "}
                Hanya stok minimum
              </label>
            </>
          ) : tab === "movements" ? (
            <div className="toolbar-filters wrap">
              <select
                aria-label="Jenis mutasi"
                className="form-select"
                value={type}
                onChange={(e) => {
                  setType(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">Semua jenis mutasi</option>
                {[
                  "opening",
                  "sale",
                  "return",
                  "void",
                  "purchase",
                  "adjustment",
                  "stocktake",
                  "transfer_out",
                  "transfer_in",
                ].map((t) => (
                  <option key={t}>{t}</option>
                ))}
              </select>
              <select
                aria-label="Produk mutasi"
                className="form-select"
                value={productFilter}
                onChange={(e) => {
                  setProductFilter(e.target.value);
                  setPage(1);
                }}
              >
                <option value="">Semua produk</option>
                {products?.data.map((p: Row) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
              </select>
              <input
                aria-label="Mutasi dari tanggal"
                className="form-control"
                type="date"
                value={from}
                onChange={(e) => {
                  setFrom(e.target.value);
                  setPage(1);
                }}
              />
              <input
                aria-label="Mutasi sampai tanggal"
                className="form-control"
                type="date"
                value={to}
                onChange={(e) => {
                  setTo(e.target.value);
                  setPage(1);
                }}
              />
            </div>
          ) : (
            <div className="toolbar-caption">
              <PackageCheck size={19} />
              {tab === "receipts"
                ? "Dokumen draft tidak memengaruhi stok sampai diposting."
                : "Pengiriman dan penerimaan dicatat sebagai dua tahap terpisah."}
            </div>
          )}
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
                    {(tab === "stocks"
                      ? [
                          "PRODUK",
                          "CABANG",
                          "STOK TERSEDIA",
                          "MINIMUM",
                          ...(can("cost.read") ? ["NILAI STOK"] : []),
                          "STATUS",
                          "",
                        ]
                      : tab === "movements"
                        ? [
                            "WAKTU / REFERENSI",
                            "PRODUK",
                            "CABANG",
                            "JENIS",
                            "SEBELUM",
                            "MUTASI",
                            "SESUDAH",
                            "PELAKU",
                          ]
                        : tab === "receipts"
                          ? [
                              "DOKUMEN",
                              "PEMASOK",
                              "CABANG",
                              "NILAI",
                              "STATUS",
                              "",
                            ]
                          : [
                              "DOKUMEN",
                              "PRODUK",
                              "DARI → TUJUAN",
                              "QTY",
                              "STATUS",
                              "",
                            ]
                    ).map((h, i) => (
                      <th key={i}>{h}</th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {data?.data.map((r: Row) => (
                    <tr key={r.id}>
                      {tab === "stocks" ? (
                        <>
                          <td>
                            <div className="product-cell">
                              <span className="product-emoji">{r.emoji}</span>
                              <div>
                                <strong>{r.name}</strong>
                                <small>{r.sku}</small>
                              </div>
                            </div>
                          </td>
                          <td>{r.branch}</td>
                          <td>
                            <strong
                              className={
                                r.quantity <= r.min_stock
                                  ? "stock-low"
                                  : "stock-healthy"
                              }
                            >
                              {r.quantity} unit
                            </strong>
                          </td>
                          <td>{r.min_stock}</td>
                          {can("cost.read") && (
                            <td>
                              {money(r.quantity * r.average_cost)}
                              <small>HPP {money(r.average_cost)} / unit</small>
                            </td>
                          )}
                          <td>
                            <span
                              className={
                                "status " +
                                (r.quantity <= r.min_stock
                                  ? "warning"
                                  : "success")
                              }
                            >
                              <i />
                              {r.quantity <= r.min_stock
                                ? "Perlu restock"
                                : "Stok aman"}
                            </span>
                          </td>
                          <td>
                            {writable && (
                              <button
                                className="btn btn-white btn-sm"
                                onClick={() => setAdjust(r)}
                              >
                                <SlidersHorizontal size={14} />
                                Sesuaikan
                              </button>
                            )}
                          </td>
                        </>
                      ) : tab === "movements" ? (
                        <>
                          <td>
                            {dateTime(r.created_at)}
                            <small className="mono">{r.reference}</small>
                          </td>
                          <td>
                            <strong>{r.product}</strong>
                            <small>{r.reason || r.sku}</small>
                          </td>
                          <td>{r.branch}</td>
                          <td>
                            <span className="category-label">{r.type}</span>
                          </td>
                          <td>{r.before_qty}</td>
                          <td
                            className={
                              r.quantity > 0
                                ? "stock-healthy fw-bold"
                                : "text-danger fw-bold"
                            }
                          >
                            {r.quantity > 0 ? "+" : ""}
                            {r.quantity}
                          </td>
                          <td>{r.after_qty}</td>
                          <td>{r.actor}</td>
                        </>
                      ) : tab === "receipts" ? (
                        <>
                          <td>
                            <button
                              className="text-link mono"
                              onClick={() => setReceiptId(r.id)}
                            >
                              {r.number}
                            </button>
                            <small>{dateTime(r.created_at)}</small>
                          </td>
                          <td>{r.supplier}</td>
                          <td>{r.branch}</td>
                          <td>{money(r.total)}</td>
                          <td>
                            <Status value={r.status} />
                          </td>
                          <td>
                            {r.status === "draft" && writable && (
                              <button
                                className="btn btn-white btn-sm"
                                disabled={busy}
                                onClick={() =>
                                  post(`/purchase-receipts/${r.id}/post`)
                                }
                              >
                                <PackageCheck size={14} /> Posting
                              </button>
                            )}
                          </td>
                        </>
                      ) : (
                        <>
                          <td>
                            <strong className="mono">{r.number}</strong>
                            <small>{dateTime(r.created_at)}</small>
                          </td>
                          <td>{r.product}</td>
                          <td>
                            {r.from_branch}
                            <small>→ {r.to_branch}</small>
                          </td>
                          <td>{r.quantity}</td>
                          <td>
                            <Status value={r.status} />
                          </td>
                          <td>
                            {writable && r.status === "shipped" && (
                              <button
                                className="btn btn-white btn-sm"
                                disabled={busy}
                                onClick={() =>
                                  post(`/inventory/transfers/${r.id}/receive`)
                                }
                              >
                                Terima stok
                              </button>
                            )}
                          </td>
                        </>
                      )}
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
      <div className="inline-hint">
        <ClipboardCheck size={17} /> Setiap perubahan stok memiliki saldo
        sebelum/sesudah, referensi dokumen, dan identitas pelaku.
      </div>
      {adjust && (
        <Modal
          title={"Penyesuaian · " + adjust.name}
          onClose={() => setAdjust(null)}
        >
          <div className="notice mx-4 mt-4">
            {adjust.branch} · Stok sistem saat dibuka:{" "}
            <b>{adjust.quantity} unit</b>
          </div>
          <DataForm
            initial={{
              quantity: adjust.quantity,
              reason: "",
              type: "stocktake",
            }}
            fields={[
              {
                key: "quantity",
                label: "Jumlah fisik / stok akhir",
                type: "number",
                min: 0,
                required: true,
              },
              {
                key: "type",
                label: "Jenis penyesuaian",
                type: "select",
                required: true,
                options: [
                  { value: "stocktake", label: "Stok opname" },
                  { value: "adjustment", label: "Koreksi stok" },
                ],
              },
              {
                key: "reason",
                label: "Alasan / hasil pemeriksaan",
                type: "textarea",
                required: true,
              },
            ]}
            onClose={() => setAdjust(null)}
            onSave={async (d) => {
              await send(
                "/inventory/adjustments",
                {
                  ...d,
                  branch_id: adjust.branch_id,
                  product_id: adjust.product_id,
                  expected_quantity: adjust.quantity,
                },
                "POST",
                crypto.randomUUID(),
              );
              setAdjust(null);
              refresh();
              toast("Penyesuaian stok berhasil dicatat.");
            }}
          />
        </Modal>
      )}
      {transfer && (
        <Modal
          title="Kirim stok antar-cabang"
          onClose={() => setTransfer(false)}
        >
          <DataForm
            initial={{
              branch_id: branch === "all" ? branches[0]?.id : branch,
              to_branch_id:
                branches.find(
                  (b) =>
                    String(b.id) !==
                    (branch === "all" ? String(branches[0]?.id) : branch),
                )?.id || "",
              product_id: products?.data[0]?.id || "",
              quantity: 1,
            }}
            fields={[
              {
                key: "branch_id",
                label: "Cabang asal",
                type: "select",
                required: true,
                options: branches
                  .filter((b) => b.active)
                  .map((b) => ({ value: b.id, label: b.name })),
              },
              {
                key: "to_branch_id",
                label: "Cabang tujuan",
                type: "select",
                required: true,
                options: branches
                  .filter((b) => b.active)
                  .map((b) => ({ value: b.id, label: b.name })),
              },
              {
                key: "product_id",
                label: "Produk",
                type: "select",
                required: true,
                options: products?.data.map((p: Row) => ({
                  value: p.id,
                  label: p.name,
                })),
              },
              {
                key: "quantity",
                label: "Jumlah dikirim",
                type: "number",
                min: 1,
                required: true,
              },
            ]}
            onClose={() => setTransfer(false)}
            submit="Konfirmasi pengiriman"
            onSave={async (d) => {
              await send(
                "/inventory/transfers",
                Object.fromEntries(
                  Object.entries(d).map(([k, v]) => [k, Number(v)]),
                ),
                "POST",
                crypto.randomUUID(),
              );
              setTransfer(false);
              refresh();
              toast("Stok dikirim. Konfirmasi penerimaan di cabang tujuan.");
            }}
          />
        </Modal>
      )}
      {purchase && (
        <Modal
          title="Penerimaan barang"
          onClose={() => {
            if (!busy) setPurchase(false);
          }}
          wide
        >
          <form
            onSubmit={async (e) => {
              e.preventDefault();
              setBusy(true);
              setFormError("");
              try {
                await send(
                  "/purchase-receipts",
                  {
                    branch_id: Number(purchaseBranch),
                    supplier_id: Number(supplier),
                    status: purchaseStatus,
                    note,
                    items: lines.map((l) => ({
                      product_id: Number(l.product_id),
                      quantity: Number(l.quantity),
                      cost: Number(l.cost),
                    })),
                  },
                  "POST",
                  crypto.randomUUID(),
                );
                setPurchase(false);
                setLines([{ product_id: "", quantity: 1, cost: 0 }]);
                setNote("");
                refresh();
                toast(
                  purchaseStatus === "posted"
                    ? "Barang diterima dan stok diperbarui."
                    : "Draft penerimaan disimpan.",
                );
              } catch (e) {
                setFormError((e as Error).message);
              } finally {
                setBusy(false);
              }
            }}
          >
            <div className="modal-body-content">
              <div className="form-grid p-0">
                <label>
                  Cabang
                  <select
                    className="form-select mt-2"
                    value={purchaseBranch}
                    onChange={(e) => setPurchaseBranch(e.target.value)}
                    required
                  >
                    {branches
                      .filter((b) => b.active)
                      .map((b) => (
                        <option value={b.id} key={b.id}>
                          {b.name}
                        </option>
                      ))}
                  </select>
                </label>
                <label>
                  Pemasok
                  <select
                    className="form-select mt-2"
                    value={supplier}
                    onChange={(e) => setSupplier(e.target.value)}
                    required
                  >
                    <option value="">Pilih pemasok</option>
                    {suppliers?.data.map((s: Row) => (
                      <option value={s.id} key={s.id}>
                        {s.name}
                      </option>
                    ))}
                  </select>
                </label>
              </div>
              <div className="table-scroll mt-4">
                <table className="table purchase-lines">
                  <thead>
                    <tr>
                      <th>Produk</th>
                      <th>Qty</th>
                      <th>Harga beli / unit</th>
                      <th />
                    </tr>
                  </thead>
                  <tbody>
                    {lines.map((l, i) => (
                      <tr key={i}>
                        <td>
                          <select
                            className="form-select"
                            aria-label={"Produk penerimaan " + (i + 1)}
                            value={l.product_id}
                            required
                            onChange={(e) =>
                              setLines((ls) =>
                                ls.map((x, n) =>
                                  n === i
                                    ? {
                                        ...x,
                                        product_id: e.target.value,
                                        cost:
                                          products?.data.find(
                                            (p: Row) =>
                                              String(p.id) === e.target.value,
                                          )?.cost || 0,
                                      }
                                    : x,
                                ),
                              )
                            }
                          >
                            <option value="">Pilih produk</option>
                            {products?.data.map((p: Row) => (
                              <option key={p.id} value={p.id}>
                                {p.name}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td>
                          <input
                            className="form-control"
                            type="number"
                            min="1"
                            required
                            aria-label={"Jumlah penerimaan " + (i + 1)}
                            value={l.quantity}
                            onChange={(e) =>
                              setLines((ls) =>
                                ls.map((x, n) =>
                                  n === i
                                    ? { ...x, quantity: Number(e.target.value) }
                                    : x,
                                ),
                              )
                            }
                          />
                        </td>
                        <td>
                          <input
                            className="form-control"
                            type="number"
                            min="0"
                            required
                            aria-label={"Harga beli " + (i + 1)}
                            value={l.cost}
                            onChange={(e) =>
                              setLines((ls) =>
                                ls.map((x, n) =>
                                  n === i
                                    ? { ...x, cost: Number(e.target.value) }
                                    : x,
                                ),
                              )
                            }
                          />
                        </td>
                        <td>
                          <button
                            type="button"
                            className="icon-button"
                            disabled={lines.length === 1}
                            onClick={() =>
                              setLines((ls) => ls.filter((_, n) => n !== i))
                            }
                            aria-label="Hapus baris"
                          >
                            <Trash2 size={15} />
                          </button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
              <button
                type="button"
                className="text-link my-3"
                onClick={() =>
                  setLines((ls) => [
                    ...ls,
                    { product_id: "", quantity: 1, cost: 0 },
                  ])
                }
              >
                <Plus size={15} />
                Tambah produk
              </button>
              <div className="purchase-total">
                Total penerimaan{" "}
                <strong>
                  {money(lines.reduce((s, l) => s + l.quantity * l.cost, 0))}
                </strong>
              </div>
              <label className="d-block mb-3">
                Status
                <select
                  className="form-select mt-2"
                  value={purchaseStatus}
                  onChange={(e) => setPurchaseStatus(e.target.value)}
                >
                  <option value="posted">Posting langsung — tambah stok</option>
                  <option value="draft">
                    Simpan draft — stok belum berubah
                  </option>
                </select>
              </label>
              <label className="d-block">
                Catatan
                <textarea
                  className="form-control mt-2"
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  maxLength={1000}
                />
              </label>
              <ErrorBox message={formError} />
            </div>
            <footer className="modal-actions">
              <button
                type="button"
                className="btn btn-light"
                disabled={busy}
                onClick={() => setPurchase(false)}
              >
                Batal
              </button>
              <button className="btn btn-primary" disabled={busy}>
                {busy ? "Menyimpan…" : "Simpan penerimaan"}
              </button>
            </footer>
          </form>
        </Modal>
      )}
      {receiptId && (
        <Modal
          title={receipt?.number || "Detail penerimaan"}
          onClose={() => setReceiptId(null)}
          wide
        >
          <div className="modal-body-content">
            {receipt ? (
              <>
                <p>
                  {receipt.supplier} · {receipt.branch} ·{" "}
                  {dateTime(receipt.created_at)}
                </p>
                <Status value={receipt.status} />
                <table className="table mt-3">
                  <thead>
                    <tr>
                      <th>Produk</th>
                      <th>Qty</th>
                      <th>Harga beli</th>
                      <th>Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    {receipt.items.map((i: Row) => (
                      <tr key={i.id}>
                        <td>{i.name}</td>
                        <td>{i.quantity}</td>
                        <td>{money(i.cost)}</td>
                        <td>{money(i.quantity * i.cost)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
                <p>{receipt.note}</p>
                <strong>Total {money(receipt.total)}</strong>
              </>
            ) : (
              <Loading />
            )}
          </div>
        </Modal>
      )}
    </>
  );
}
