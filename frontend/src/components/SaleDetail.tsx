import { useState } from "react";
import { Printer, Undo2, Ban, CheckCircle2 } from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import { Row, money, dateTime, send } from "../lib/api";
import { Modal, ErrorBox, Loading, Status } from "./UI";
export default function SaleDetail({
  id,
  onClose,
}: {
  id: number;
  onClose: () => void;
}) {
  const { data: s, error, loading } = useResource<Row>("/sales/" + id);
  const { can, toast, refresh } = useWorkspace();
  const [mode, setMode] = useState("receipt");
  const [quantities, setQuantities] = useState<Row>({});
  const [conditions, setConditions] = useState<Row>({});
  const [reason, setReason] = useState("");
  const [method, setMethod] = useState("cash");
  const [busy, setBusy] = useState(false);
  const [actionError, setActionError] = useState("");
  async function reverse() {
    setBusy(true);
    setActionError("");
    try {
      const items = (s?.items || [])
        .filter((x: Row) => Number(quantities[x.id]) > 0)
        .map((x: Row) => ({
          sale_item_id: x.id,
          quantity: Number(quantities[x.id]),
          condition: conditions[x.id] || "resellable",
        }));
      if (mode === "return" && !items.length)
        throw new Error("Pilih kuantitas item yang akan diretur.");
      const result = await send(
        `/sales/${id}/${mode === "void" ? "void" : "returns"}`,
        { reason, method, ...(mode === "return" ? { items } : {}) },
        "POST",
        crypto.randomUUID(),
      );
      toast(`Berhasil. Penyelesaian ${money(result.amount)} dicatat.`);
      refresh();
      setMode("receipt");
      setQuantities({});
    } catch (e) {
      setActionError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <Modal
      title={
        mode === "receipt"
          ? "Detail transaksi"
          : mode === "void"
            ? "Batalkan transaksi"
            : "Retur & pengembalian dana"
      }
      onClose={onClose}
      wide
    >
      <ErrorBox message={error} />
      {loading ? (
        <Loading />
      ) : (
        s && (
          <>
            <div className="detail-summary">
              <div>
                <span className="small-label">{s.number}</span>
                <h3>{money(s.total)}</h3>
                <span>
                  {dateTime(s.created_at, s.branch.timezone)} · {s.cashier}
                </span>
              </div>
              <Status value={s.status} />
            </div>
            {mode === "receipt" ? (
              <>
                <section className="receipt-print">
                  <div className="receipt-header">
                    <strong>{s.settings.name}</strong>
                    <span>{s.branch.name}</span>
                    <small>
                      {s.branch.address} · {s.branch.phone}
                    </small>
                    <small>
                      {s.number} · {dateTime(s.created_at, s.branch.timezone)}
                    </small>
                    <small>
                      Kasir: {s.cashier} · {s.customer}
                    </small>
                  </div>
                  <div className="table-scroll">
                    <table className="table">
                      <thead>
                        <tr>
                          <th>Produk</th>
                          <th>Qty</th>
                          <th>Harga</th>
                          <th>Diskon</th>
                          <th>Total + pajak</th>
                        </tr>
                      </thead>
                      <tbody>
                        {s.items.map((i: Row) => (
                          <tr key={i.id}>
                            <td>
                              <strong>{i.name}</strong>
                              <small>
                                {i.sku}
                                {i.returned_quantity > 0 &&
                                  ` · ${i.returned_quantity} diretur`}
                              </small>
                            </td>
                            <td>{i.quantity}</td>
                            <td>{money(i.price)}</td>
                            <td>{money(i.discount)}</td>
                            <td>{money(i.total)}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                  <div className="receipt-totals">
                    {[
                      ["Subtotal", s.subtotal],
                      ["Diskon", -s.discount],
                      [`Pajak (${s.tax_rate / 100}%)`, s.tax],
                      ["Total tagihan", s.total],
                      ["Uang diterima", s.received],
                      ["Kembalian", s.change_amount],
                    ].map(([label, v]) => (
                      <div key={String(label)}>
                        <span>{label}</span>
                        <strong>{money(v)}</strong>
                      </div>
                    ))}
                  </div>
                  <div className="payment-detail">
                    {s.payments.map((p: Row) => (
                      <div key={p.id}>
                        <span>
                          {p.method.toUpperCase()} · {p.reference || "Tunai"}
                        </span>
                        <strong>{money(p.amount)}</strong>
                      </div>
                    ))}
                  </div>
                  {s.note && <p className="receipt-note">Catatan: {s.note}</p>}
                  <p className="receipt-footer">{s.settings.receipt_footer}</p>
                </section>
                {s.returns.length > 0 && (
                  <div className="return-history">
                    <h4>Riwayat koreksi</h4>
                    {s.returns.map((r: Row) => (
                      <div key={r.id}>
                        <span>
                          {r.number}
                          <small>
                            {r.reason} · {r.method} · {dateTime(r.created_at)}
                          </small>
                        </span>
                        <strong>−{money(r.amount)}</strong>
                      </div>
                    ))}
                  </div>
                )}
                <footer className="modal-actions">
                  {can("sales.reverse") &&
                    s.status !== "void" &&
                    s.status !== "returned" && (
                      <>
                        <button
                          className="btn btn-light text-danger"
                          onClick={() => {
                            setMode("void");
                            setActionError("");
                          }}
                          disabled={s.status === "partial_return"}
                        >
                          <Ban size={16} />
                          Void
                        </button>
                        <button
                          className="btn btn-light"
                          onClick={() => {
                            setMode("return");
                            setActionError("");
                          }}
                        >
                          <Undo2 size={16} />
                          Retur
                        </button>
                      </>
                    )}
                  <button
                    className="btn btn-primary"
                    onClick={() => window.print()}
                  >
                    <Printer size={16} /> Cetak / Simpan PDF
                  </button>
                </footer>
              </>
            ) : (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  reverse();
                }}
              >
                <div className="modal-body-content">
                  {mode === "void" ? (
                    <div className="notice warning">
                      Pembatalan mencatat refund penuh dan mengembalikan seluruh
                      barang ke stok. Histori transaksi tetap tersimpan.
                    </div>
                  ) : (
                    <div className="table-scroll">
                      <table className="table">
                        <thead>
                          <tr>
                            <th>Produk</th>
                            <th>Sisa</th>
                            <th>Retur</th>
                            <th>Kondisi</th>
                          </tr>
                        </thead>
                        <tbody>
                          {s.items.map((i: Row) => (
                            <tr key={i.id}>
                              <td>{i.name}</td>
                              <td>{i.quantity - i.returned_quantity}</td>
                              <td>
                                <input
                                  aria-label={"Qty retur " + i.name}
                                  className="form-control qty-input"
                                  type="number"
                                  min="0"
                                  max={i.quantity - i.returned_quantity}
                                  value={quantities[i.id] || 0}
                                  onChange={(e) =>
                                    setQuantities({
                                      ...quantities,
                                      [i.id]: Number(e.target.value),
                                    })
                                  }
                                />
                              </td>
                              <td>
                                <select
                                  aria-label={"Kondisi " + i.name}
                                  className="form-select"
                                  value={conditions[i.id] || "resellable"}
                                  onChange={(e) =>
                                    setConditions({
                                      ...conditions,
                                      [i.id]: e.target.value,
                                    })
                                  }
                                >
                                  <option value="resellable">Layak jual</option>
                                  <option value="damaged">
                                    Rusak / karantina
                                  </option>
                                </select>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  )}
                  <label className="d-block mb-3">
                    Alasan wajib
                    <textarea
                      required
                      minLength={5}
                      maxLength={1000}
                      className="form-control mt-2"
                      value={reason}
                      onChange={(e) => setReason(e.target.value)}
                    />
                  </label>
                  <label className="d-block">
                    Metode penyelesaian
                    <select
                      className="form-select mt-2"
                      value={method}
                      onChange={(e) => setMethod(e.target.value)}
                    >
                      {[
                        "cash",
                        "qris",
                        "debit",
                        "transfer",
                        "store_credit",
                      ].map((m) => (
                        <option key={m}>{m}</option>
                      ))}
                    </select>
                  </label>
                  <small className="text-secondary d-block mt-2">
                    Refund dicatat manual. Pastikan dana atau kredit toko
                    benar-benar diselesaikan.
                  </small>
                  <ErrorBox message={actionError} />
                </div>
                <footer className="modal-actions">
                  <button
                    type="button"
                    className="btn btn-light"
                    disabled={busy}
                    onClick={() => setMode("receipt")}
                  >
                    Kembali
                  </button>
                  <button
                    className={
                      "btn " + (mode === "void" ? "btn-danger" : "btn-primary")
                    }
                    disabled={busy}
                  >
                    <CheckCircle2 size={16} />
                    {busy
                      ? "Memproses…"
                      : mode === "void"
                        ? "Konfirmasi void & refund"
                        : "Konfirmasi retur"}
                  </button>
                </footer>
              </form>
            )}
          </>
        )
      )}
    </Modal>
  );
}
