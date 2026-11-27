import { useState } from "react";
import { ArrowUpRight, ReceiptText } from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import { query, money, dateTime } from "../lib/api";
import {
  SearchBox,
  Pagination,
  ErrorBox,
  Loading,
  Status,
  Empty,
} from "../components/UI";
import { PageHeading } from "./Dashboard";
import SaleDetail from "../components/SaleDetail";
export default function Sales() {
  const { branch } = useWorkspace();
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [status, setStatus] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [selected, setSelected] = useState<number | null>(null);
  const { data, error, loading } = useResource(
    "/sales" + query({ branch_id: branch, search, page, status, from, to }),
  );
  return (
    <>
      <PageHeading
        eyebrow="SALES WORKSPACE"
        title="Transaksi penjualan"
        description="Telusuri setiap penjualan, struk, dan pengembalian dana."
      />
      <section className="panel">
        <div className="list-toolbar">
          <SearchBox
            value={search}
            onChange={(v) => {
              setSearch(v);
              setPage(1);
            }}
            placeholder="Cari nomor transaksi…"
          />
          <div className="toolbar-filters">
            <input
              aria-label="Tanggal mulai"
              type="date"
              className="form-control"
              value={from}
              onChange={(e) => {
                setFrom(e.target.value);
                setPage(1);
              }}
            />
            <span>—</span>
            <input
              aria-label="Tanggal akhir"
              type="date"
              className="form-control"
              value={to}
              onChange={(e) => {
                setTo(e.target.value);
                setPage(1);
              }}
            />
            <select
              aria-label="Status transaksi"
              className="form-select"
              value={status}
              onChange={(e) => {
                setStatus(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Semua status</option>
              <option value="paid">Lunas</option>
              <option value="partial_return">Retur sebagian</option>
              <option value="returned">Diretur</option>
              <option value="void">Dibatalkan</option>
            </select>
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
                    <th>NO. TRANSAKSI</th>
                    <th>WAKTU</th>
                    <th>PELANGGAN</th>
                    <th>CABANG / KASIR</th>
                    <th>TOTAL</th>
                    <th>STATUS</th>
                    <th />
                  </tr>
                </thead>
                <tbody>
                  {data?.data.map((s: any) => (
                    <tr
                      key={s.id}
                      className="clickable"
                      onClick={() => setSelected(s.id)}
                    >
                      <td>
                        <strong className="transaction-number">
                          {s.number}
                        </strong>
                      </td>
                      <td>{dateTime(s.created_at)}</td>
                      <td>{s.customer || "Pelanggan umum"}</td>
                      <td>
                        <strong>{s.branch}</strong>
                        <small>{s.cashier}</small>
                      </td>
                      <td className="fw-semibold">{money(s.total)}</td>
                      <td>
                        <Status value={s.status} />
                      </td>
                      <td>
                        <button
                          className="icon-button"
                          aria-label={"Detail " + s.number}
                          onClick={() => setSelected(s.id)}
                        >
                          <ArrowUpRight size={17} />
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {!data?.data.length && (
              <Empty text="Tidak ada transaksi pada filter ini." />
            )}
            <Pagination data={data} onPage={setPage} />
          </>
        )}
      </section>
      <div className="inline-hint">
        <ReceiptText size={16} /> Klik transaksi untuk mencetak struk, memproses
        retur, atau melakukan void sesuai izin akun.
      </div>
      {selected && (
        <SaleDetail id={selected} onClose={() => setSelected(null)} />
      )}
    </>
  );
}
