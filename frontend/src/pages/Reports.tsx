import { useState } from "react";
import { Download, CalendarDays, Printer, Info } from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import {
  money,
  number,
  today,
  query,
  downloadReport,
  fetchAllPages,
  Row,
} from "../lib/api";
import { ErrorBox, Loading, Empty } from "../components/UI";
import { PageHeading } from "./Dashboard";
export default function Reports() {
  const { branch, toast, can } = useWorkspace();
  const [from, setFrom] = useState(today().slice(0, 7) + "-01");
  const [to, setTo] = useState(today());
  const [tab, setTab] = useState("daily");
  const [category, setCategory] = useState("");
  const [product, setProduct] = useState("");
  const [cashier, setCashier] = useState("");
  const params = {
    branch_id: branch,
    from,
    to,
    category_id: category,
    product_id: product,
    user_id: cashier,
  };
  const { data, error, loading } = useResource(
    "/reports/sales" + query(params),
  );
  const { data: categories } = useResource("/categories");
  const { data: products } = useResource("/products", fetchAllPages);
  const { data: users } = useResource(
    "/reports/cashiers" + query({ branch_id: branch }),
  );
  const rows = data?.[tab] || [];
  return (
    <>
      <PageHeading
        eyebrow="BUSINESS INSIGHTS"
        title="Laporan & analitik"
        description="Ubah transaksi menjadi keputusan bisnis yang lebih baik."
      >
        <button className="btn btn-white" onClick={() => window.print()}>
          <Printer size={16} /> Cetak PDF
        </button>
        <button
          className="btn btn-primary"
          onClick={() =>
            downloadReport(params).catch((e) => toast(e.message, true))
          }
        >
          <Download size={16} /> Ekspor CSV
        </button>
      </PageHeading>
      <section className="panel report-filters">
        <CalendarDays size={19} />
        <label>
          Dari
          <input
            type="date"
            className="form-control"
            value={from}
            onChange={(e) => setFrom(e.target.value)}
          />
        </label>
        <label>
          Sampai
          <input
            type="date"
            className="form-control"
            value={to}
            onChange={(e) => setTo(e.target.value)}
          />
        </label>
        <label>
          Kategori
          <select
            className="form-select"
            value={category}
            onChange={(e) => setCategory(e.target.value)}
          >
            <option value="">Semua kategori</option>
            {categories?.data.map((c: Row) => (
              <option key={c.id} value={c.id}>
                {c.name}
              </option>
            ))}
          </select>
        </label>
        <label>
          Produk
          <select
            className="form-select"
            value={product}
            onChange={(e) => setProduct(e.target.value)}
          >
            <option value="">Semua produk</option>
            {products?.data.map((p: Row) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </select>
        </label>
        {users && (
          <label>
            Kasir
            <select
              className="form-select"
              value={cashier}
              onChange={(e) => setCashier(e.target.value)}
            >
              <option value="">Semua kasir</option>
              {users.data.map((u: Row) => (
                <option key={u.id} value={u.id}>
                  {u.name}
                </option>
              ))}
            </select>
          </label>
        )}
      </section>
      <ErrorBox message={error} />
      {loading ? (
        <Loading />
      ) : (
        data && (
          <>
            <div className="report-metrics">
              {[
                ["Penjualan bruto", data.totals.gross],
                ["Diskon", data.totals.discount],
                ["Refund termasuk pajak", data.totals.refund],
                ["Penjualan neto", data.totals.net],
                ["Pajak bersih", data.totals.tax],
                ["Laba kotor*", data.totals.profit],
              ].map(([label, value]) => (
                <div className="panel" key={label}>
                  <span>{label}</span>
                  <strong>{money(value)}</strong>
                </div>
              ))}
            </div>
            <div className="page-tabs">
              {[
                ["daily", "Penjualan harian"],
                ["products", "Produk terlaris"],
                ["branches", "Perbandingan cabang"],
                ["cashiers", "Performa kasir"],
              ].map(([id, label]) => (
                <button
                  key={id}
                  className={tab === id ? "active" : ""}
                  onClick={() => setTab(id)}
                >
                  {label}
                </button>
              ))}
            </div>
            <section className="panel">
              <div className="panel-heading">
                <div>
                  <h2>
                    {tab === "daily"
                      ? "Penjualan per hari"
                      : tab === "products"
                        ? "Peringkat produk berdasarkan unit bersih"
                        : tab === "branches"
                          ? "Performa seluruh cabang terpilih"
                          : "Performa kasir pembuat transaksi"}
                  </h2>
                  <p>
                    {from} — {to} · {data.period.timezone}
                  </p>
                </div>
                <span className="category-label">
                  {number(data.totals.transactions)} transaksi aktif
                </span>
              </div>
              <div className="table-scroll">
                <table className="table">
                  <thead>
                    <tr>
                      <th>
                        {tab === "daily"
                          ? "TANGGAL"
                          : tab === "products"
                            ? "PRODUK"
                            : tab === "branches"
                              ? "CABANG"
                              : "KASIR"}
                      </th>
                      <th>UNIT BERSIH</th>
                      <th>TRANSAKSI</th>
                      <th>PENJUALAN NETO</th>
                      <th>PAJAK</th>
                      <th>HPP*</th>
                      <th>LABA KOTOR*</th>
                    </tr>
                  </thead>
                  <tbody>
                    {rows.map((r: Row) => (
                      <tr key={r.id}>
                        <td>
                          <strong>{tab === "daily" ? r.id : r.name}</strong>
                        </td>
                        <td>{number(r.quantity)}</td>
                        <td>{number(r.transactions)}</td>
                        <td>{money(r.net)}</td>
                        <td>{money(r.tax)}</td>
                        <td>{money(r.cost)}</td>
                        <td className="stock-healthy fw-semibold">
                          {money(r.profit)}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                  <tfoot>
                    <tr>
                      <td>Total</td>
                      <td>{number(data.totals.quantity)}</td>
                      <td>{number(data.totals.transactions)}</td>
                      <td>{money(data.totals.net)}</td>
                      <td>{money(data.totals.tax)}</td>
                      <td>{money(data.totals.cost)}</td>
                      <td>{money(data.totals.profit)}</td>
                    </tr>
                  </tfoot>
                </table>
              </div>
              {!rows.length && <Empty />}
            </section>
            <div className="report-definition">
              <Info size={18} />
              <div>
                <strong>Definisi & asumsi perhitungan</strong>
                <p>
                  {data.definition} *Metode HPP ini perlu persetujuan bisnis
                  sebelum digunakan sebagai laporan akuntansi resmi. Nilai
                  persediaan saat ini: {money(data.stock_value)}. Transaksi
                  produk dapat muncul di beberapa baris; jumlah transaksi per
                  produk tidak dijumlahkan.
                </p>
              </div>
            </div>
          </>
        )
      )}
    </>
  );
}
