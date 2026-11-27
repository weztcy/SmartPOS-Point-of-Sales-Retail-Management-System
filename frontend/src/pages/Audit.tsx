import { useState } from "react";
import { ShieldCheck, ArrowUpRight } from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import { query, dateTime, Row } from "../lib/api";
import { PageHeading } from "./Dashboard";
import { Pagination, Loading, ErrorBox, Empty, Modal } from "../components/UI";
export default function Audit() {
  const { branch } = useWorkspace();
  const [action, setAction] = useState("");
  const [entity, setEntity] = useState("");
  const [user, setUser] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [page, setPage] = useState(1);
  const [detail, setDetail] = useState<Row | null>(null);
  const { data, error, loading } = useResource(
    "/audit-logs" +
      query({
        branch_id: branch,
        action,
        entity,
        user_id: user,
        from,
        to,
        page,
      }),
  );
  return (
    <>
      <PageHeading
        eyebrow="ACCOUNTABILITY"
        title="Audit log"
        description="Jejak aktivitas yang utuh untuk bisnis yang dapat dipercaya."
      />
      <div className="notice mb-4">
        <ShieldCheck size={18} /> Catatan audit hanya dapat dibaca. Perubahan
        harga, akses, stok, dan transaksi selalu memiliki jejak pelaku.
      </div>
      <section className="panel">
        <div className="list-toolbar">
          <div className="toolbar-filters wrap">
            <select
              aria-label="Filter aksi"
              className="form-select"
              value={action}
              onChange={(e) => {
                setAction(e.target.value);
                setPage(1);
              }}
            >
              <option value="">Semua aksi</option>
              {[
                "created",
                "updated",
                "login",
                "login.failed",
                "logout",
                "sale.paid",
                "sale.return",
                "sale.void",
                "stock.adjustment",
                "stock.stocktake",
                "purchase.posted",
                "purchase.draft",
                "transfer.shipped",
                "transfer.received",
                "return.quarantine",
                "password.changed",
              ].map((a) => (
                <option key={a}>{a}</option>
              ))}
            </select>
            <input
              className="form-control"
              aria-label="Filter entitas audit"
              placeholder="Entitas, mis. products"
              value={entity}
              onChange={(e) => {
                setEntity(e.target.value);
                setPage(1);
              }}
            />
            <input
              className="form-control"
              type="number"
              min="1"
              aria-label="ID pengguna audit"
              placeholder="ID pengguna"
              value={user}
              onChange={(e) => {
                setUser(e.target.value);
                setPage(1);
              }}
            />
            <input
              className="form-control"
              type="date"
              aria-label="Audit dari tanggal"
              value={from}
              onChange={(e) => {
                setFrom(e.target.value);
                setPage(1);
              }}
            />
            <input
              className="form-control"
              type="date"
              aria-label="Audit sampai tanggal"
              value={to}
              onChange={(e) => {
                setTo(e.target.value);
                setPage(1);
              }}
            />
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
                    <th>WAKTU</th>
                    <th>PELAKU</th>
                    <th>AKSI</th>
                    <th>ENTITAS / ID</th>
                    <th>CABANG</th>
                    <th>ALASAN</th>
                    <th />
                  </tr>
                </thead>
                <tbody>
                  {data?.data.map((a: Row) => (
                    <tr key={a.id}>
                      <td>{dateTime(a.created_at)}</td>
                      <td>
                        <strong>{a.actor || "Tidak terautentikasi"}</strong>
                        <small>ID {a.user_id || "—"}</small>
                      </td>
                      <td>
                        <span className="category-label">{a.action}</span>
                      </td>
                      <td>
                        {a.entity}
                        <small>#{a.entity_id}</small>
                      </td>
                      <td>{a.branch || "Organisasi"}</td>
                      <td>{a.reason || "—"}</td>
                      <td>
                        <button
                          className="icon-button"
                          aria-label="Detail audit"
                          onClick={() => setDetail(a)}
                        >
                          <ArrowUpRight size={17} />
                        </button>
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
      {detail && (
        <Modal
          title={"Audit #" + detail.id + " · " + detail.action}
          onClose={() => setDetail(null)}
          wide
        >
          <div className="audit-detail">
            <div>
              <h3>Sebelum</h3>
              <pre>
                {JSON.stringify(
                  detail.before_data ? JSON.parse(detail.before_data) : null,
                  null,
                  2,
                )}
              </pre>
            </div>
            <div>
              <h3>Sesudah</h3>
              <pre>
                {JSON.stringify(
                  detail.after_data ? JSON.parse(detail.after_data) : null,
                  null,
                  2,
                )}
              </pre>
            </div>
          </div>
          <div className="modal-body-content pt-0">
            {detail.reason || "Tidak ada catatan tambahan."}
          </div>
        </Modal>
      )}
    </>
  );
}
