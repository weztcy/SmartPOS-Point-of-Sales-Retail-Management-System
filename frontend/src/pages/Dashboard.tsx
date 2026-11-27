import { useState } from "react";
import {
  ArrowUpRight,
  ArrowRight,
  ShoppingBag,
  Wallet,
  ReceiptText,
  TrendingUp,
  CalendarDays,
  ChevronDown,
  AlertTriangle,
  Plus,
  Download,
  Store,
} from "lucide-react";
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
} from "recharts";
import { useResource, useWorkspace } from "../lib/context";
import { money, number, today, query, downloadReport } from "../lib/api";
import { ErrorBox, Loading, Status, Empty } from "../components/UI";
import SaleDetail from "../components/SaleDetail";
export function PageHeading({
  eyebrow,
  title,
  description,
  children,
}: {
  eyebrow?: string;
  title: string;
  description: string;
  children?: React.ReactNode;
}) {
  return (
    <div className="page-heading">
      <div>
        {eyebrow && <span className="eyebrow">{eyebrow}</span>}
        <h1>{title}</h1>
        <p>{description}</p>
      </div>
      <div className="heading-actions">{children}</div>
    </div>
  );
}
export default function Dashboard() {
  const { branch, user, navigate, can, toast } = useWorkspace();
  const [days, setDays] = useState("7");
  const [sale, setSale] = useState<number | null>(null);
  const end = today();
  const start = new Date(end + "T12:00:00Z");
  start.setUTCDate(start.getUTCDate() - Number(days) + 1);
  const params = {
    branch_id: branch,
    from: start.toISOString().slice(0, 10),
    to: end,
  };
  const { data, error, loading } = useResource(
    "/reports/sales" + query(params),
  );
  const t = data?.totals;
  return (
    <>
      <PageHeading
        eyebrow="BUSINESS OVERVIEW"
        title={`Selamat datang, ${user.name.split(" ")[0]} 👋`}
        description="Mari lihat bagaimana bisnis Anda bertumbuh hari ini."
      >
        <button
          className="btn btn-white"
          onClick={() =>
            downloadReport(params).catch((e) => toast(e.message, true))
          }
        >
          <Download size={16} /> Ekspor
        </button>
        {can("sales.write") && (
          <button className="btn btn-primary" onClick={() => navigate("pos")}>
            <Plus size={17} /> Transaksi baru
          </button>
        )}
      </PageHeading>
      <div className="dashboard-filter">
        <div>
          <span className="live-dot" />
          <strong>Ringkasan bisnis</strong>
          <span className="filter-divider" />
          Data dari transaksi tersimpan
        </div>
        <div className="period-select">
          <CalendarDays size={16} />
          <select
            aria-label="Periode ringkasan"
            value={days}
            onChange={(e) => setDays(e.target.value)}
          >
            <option value="1">Hari ini</option>
            <option value="7">7 hari terakhir</option>
            <option value="30">30 hari terakhir</option>
          </select>
          <ChevronDown size={14} />
        </div>
      </div>
      <ErrorBox message={error} />
      {loading ? (
        <Loading />
      ) : (
        data && (
          <>
            <div className="kpi-grid">
              {[
                {
                  label: "Penjualan neto",
                  value: money(t.net),
                  icon: Wallet,
                  note: "Setelah diskon & retur",
                  color: "green",
                },
                {
                  label: "Transaksi berhasil",
                  value: number(t.transactions),
                  icon: ReceiptText,
                  note: `${number(t.voids)} transaksi dibatalkan`,
                  color: "blue",
                },
                {
                  label: "Produk terjual",
                  value: number(t.quantity),
                  icon: ShoppingBag,
                  note: "Unit bersih setelah retur",
                  color: "orange",
                },
                {
                  label: "Laba kotor",
                  value: money(t.profit),
                  icon: TrendingUp,
                  note: "HPP rata-rata · asumsi demo",
                  color: "purple",
                },
              ].map((k) => (
                <section className="kpi-card" key={k.label}>
                  <div>
                    <span>{k.label}</span>
                    <div className={"kpi-icon " + k.color}>
                      <k.icon size={19} />
                    </div>
                  </div>
                  <strong>{k.value}</strong>
                  <small>
                    <span className={"metric-dot " + k.color} />
                    {k.note}
                  </small>
                </section>
              ))}
            </div>
            <div className="dashboard-main-grid">
              <section className="panel sales-chart">
                <div className="panel-heading">
                  <div>
                    <h2>Tren penjualan</h2>
                    <p>Perjalanan penjualan bisnis Anda</p>
                  </div>
                  <span className="chart-legend">
                    <i />
                    Penjualan neto
                  </span>
                </div>
                <div className="chart-total">
                  {money(t.net)}
                  <span>
                    {days === "1" ? "Hari ini" : `${days} hari terakhir`}
                  </span>
                </div>
                <div className="chart-container">
                  <ResponsiveContainer width="100%" height="100%">
                    <AreaChart
                      data={data.daily}
                      margin={{ top: 15, right: 12, left: 0, bottom: 0 }}
                    >
                      <defs>
                        <linearGradient
                          id="salesGradient"
                          x1="0"
                          y1="0"
                          x2="0"
                          y2="1"
                        >
                          <stop
                            offset="0%"
                            stopColor="#15916a"
                            stopOpacity={0.22}
                          />
                          <stop
                            offset="100%"
                            stopColor="#15916a"
                            stopOpacity={0}
                          />
                        </linearGradient>
                      </defs>
                      <CartesianGrid
                        vertical={false}
                        stroke="#edf0ee"
                        strokeDasharray="4 4"
                      />
                      <XAxis
                        dataKey="id"
                        tickFormatter={(v) =>
                          new Date(v + "T12:00:00Z").toLocaleDateString(
                            "id-ID",
                            { day: "numeric", month: "short" },
                          )
                        }
                        tickLine={false}
                        axisLine={false}
                        tick={{ fontSize: 11, fill: "#8a938e" }}
                        minTickGap={26}
                        dy={12}
                      />
                      <YAxis
                        tickFormatter={(v) =>
                          v >= 1000000 ? `${v / 1000000} jt` : `${v / 1000} rb`
                        }
                        tickLine={false}
                        axisLine={false}
                        tick={{ fontSize: 11, fill: "#8a938e" }}
                        width={55}
                      />
                      <Tooltip
                        formatter={(v) => [money(Number(v)), "Penjualan neto"]}
                        labelFormatter={(v) => String(v)}
                        contentStyle={{
                          borderRadius: 12,
                          border: "1px solid #e4e9e5",
                          fontSize: 12,
                        }}
                      />
                      <Area
                        type="monotone"
                        dataKey="net"
                        stroke="#19876a"
                        strokeWidth={3}
                        fill="url(#salesGradient)"
                        activeDot={{ r: 5, strokeWidth: 4, stroke: "#d4eee0" }}
                      />
                    </AreaChart>
                  </ResponsiveContainer>
                </div>
                <div className="chart-caption">
                  <span>
                    Rata-rata transaksi <b>{money(t.average)}</b>
                  </span>
                  <span>
                    Pajak tercatat terpisah <b>{money(t.tax)}</b>
                  </span>
                </div>
              </section>
              <section className="panel top-products">
                <div className="panel-heading">
                  <div>
                    <h2>Produk terlaris</h2>
                    <p>Favorit pelanggan Anda</p>
                  </div>
                  <button
                    className="icon-button"
                    aria-label="Lihat laporan produk"
                    onClick={() => navigate("reports")}
                  >
                    <ArrowUpRight size={19} />
                  </button>
                </div>
                {data.products.length ? (
                  data.products.slice(0, 5).map((p: any, i: number) => (
                    <div className="top-product" key={p.id}>
                      <span className="rank">
                        {String(i + 1).padStart(2, "0")}
                      </span>
                      <span className={"product-emoji tone-" + (i % 4)}>
                        {p.emoji}
                      </span>
                      <div>
                        <strong>{p.name}</strong>
                        <small>{number(p.quantity)} unit terjual</small>
                      </div>
                      <span className="product-revenue">{money(p.net)}</span>
                    </div>
                  ))
                ) : (
                  <Empty />
                )}
                <button
                  className="text-link panel-link"
                  onClick={() => navigate("reports")}
                >
                  Lihat laporan produk <ArrowRight size={15} />
                </button>
              </section>
            </div>
            <div className="dashboard-lower-grid">
              <section className="panel recent-sales">
                <div className="panel-heading">
                  <div>
                    <h2>Transaksi terbaru</h2>
                    <p>Setiap transaksi tercatat dengan baik</p>
                  </div>
                  <button
                    className="text-link"
                    onClick={() => navigate("sales")}
                  >
                    Lihat semua
                    <ArrowRight size={15} />
                  </button>
                </div>
                <div className="table-scroll">
                  <table className="table">
                    <thead>
                      <tr>
                        <th>TRANSAKSI</th>
                        <th>PELANGGAN</th>
                        <th>TOTAL</th>
                        <th>STATUS</th>
                        <th />
                      </tr>
                    </thead>
                    <tbody>
                      {data.recent.map((s: any) => (
                        <tr
                          key={s.id}
                          onClick={() => setSale(s.id)}
                          className="clickable"
                        >
                          <td>
                            <strong className="transaction-number">
                              {s.number}
                            </strong>
                            <small>
                              {new Date(
                                s.created_at.replace(" ", "T") + "Z",
                              ).toLocaleTimeString("id-ID", {
                                hour: "2-digit",
                                minute: "2-digit",
                              })}{" "}
                              · {s.cashier}
                            </small>
                          </td>
                          <td>{s.customer || "Pelanggan umum"}</td>
                          <td className="fw-semibold">{money(s.total)}</td>
                          <td>
                            <Status value={s.status} />
                          </td>
                          <td>
                            <ArrowUpRight size={16} />
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                  {!data.recent.length && <Empty />}
                </div>
              </section>
              <div className="dashboard-side-stack">
                <section className="stock-alert">
                  <div className="alert-heading">
                    <span>
                      <AlertTriangle size={18} />
                    </span>
                    <span>Waktunya restock</span>
                    <b>{data.low_stock.length}</b>
                  </div>
                  <p>Pastikan produk favorit selalu tersedia di rak Anda.</p>
                  {data.low_stock.slice(0, 3).map((p: any) => (
                    <div className="low-stock-row" key={p.id}>
                      <span>
                        {p.name}
                        <small>{p.branch}</small>
                      </span>
                      <b>
                        {p.quantity} <small>tersisa</small>
                      </b>
                    </div>
                  ))}
                  {!data.low_stock.length && (
                    <p>Seluruh stok berada di atas minimum.</p>
                  )}
                  <button onClick={() => navigate("inventory")}>
                    Kelola persediaan
                    <ArrowRight size={15} />
                  </button>
                </section>
                <section className="branch-mini">
                  <div>
                    <Store size={19} />
                    <span>Bisnis di setiap cabang</span>
                  </div>
                  {data.branches.map((b: any) => (
                    <div className="branch-performance" key={b.id}>
                      <span>{b.name}</span>
                      <strong>{money(b.net)}</strong>
                    </div>
                  ))}
                </section>
              </div>
            </div>
            <div className="insight-note">
              <span>✦</span>
              <p>
                Ruang untuk bertumbuh.
                <span>
                  {" "}
                  Dashboard ini mengikuti cabang dan periode yang Anda pilih.
                  Angka neto sudah memperhitungkan koreksi transaksi.
                </span>
              </p>
              <span>SMARTPOS INSIGHT</span>
            </div>
          </>
        )
      )}
      {sale && <SaleDetail id={sale} onClose={() => setSale(null)} />}
    </>
  );
}
