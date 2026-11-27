import { useState } from "react";
import { Store, UserRound, ShieldCheck, Settings2 } from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import { send, setToken, Row } from "../lib/api";
import { PageHeading } from "./Dashboard";
import { DataForm, Loading, ErrorBox, Modal } from "../components/UI";
export default function SettingsPage() {
  const { user, can, toast, refresh } = useWorkspace();
  const { data, error, loading } = useResource<Row>("/settings");
  const [password, setPassword] = useState(false);
  return (
    <>
      <PageHeading
        eyebrow="WORKSPACE SETTINGS"
        title="Pengaturan"
        description="Sesuaikan identitas toko dan kontrol operasional bisnis Anda."
      />
      <div className="settings-grid">
        <section className="panel">
          <div className="panel-heading">
            <div>
              <h2>
                <Store size={18} /> Profil toko & kebijakan
              </h2>
              <p>Pengaturan berlaku pada satu organisasi.</p>
            </div>
          </div>
          <ErrorBox message={error} />
          {loading ? (
            <Loading />
          ) : data && can("settings.write") ? (
            <DataForm
              key={JSON.stringify(data)}
              initial={data}
              fields={[
                {
                  key: "name",
                  label: "Nama toko / organisasi",
                  required: true,
                },
                {
                  key: "return_days",
                  label: "Batas waktu retur (hari)",
                  type: "number",
                  min: 0,
                  max: 365,
                  required: true,
                },
                {
                  key: "cashier_discount_limit",
                  label: "Batas diskon kasir (%)",
                  type: "number",
                  min: 0,
                  max: 100,
                  required: true,
                },
                {
                  key: "receipt_footer",
                  label: "Pesan pada struk",
                  type: "textarea",
                  required: true,
                },
              ]}
              onClose={() => refresh()}
              onSave={async (d) => {
                await send("/settings", d, "PUT");
                refresh();
                toast("Pengaturan toko diperbarui.");
              }}
              submit="Simpan pengaturan"
            />
          ) : (
            <div className="modal-body-content">
              <strong>{data?.name}</strong>
              <p>{data?.receipt_footer}</p>
              <span>
                Batas retur {data?.return_days} hari · Diskon kasir maksimal{" "}
                {data?.cashier_discount_limit}%
              </span>
            </div>
          )}
        </section>
        <div className="settings-stack">
          <section className="panel">
            <div className="panel-heading">
              <h2>
                <UserRound size={18} /> Profil Anda
              </h2>
            </div>
            <div className="modal-body-content pt-0">
              <span className="avatar">
                {user.name
                  .split(" ")
                  .map((n) => n[0])
                  .slice(0, 2)
                  .join("")}
              </span>
              <h3 className="mt-3">{user.name}</h3>
              <p>{user.email}</p>
              <span className="role-label">{user.role}</span>
              <button
                className="btn btn-white w-100 mt-4"
                onClick={() => setPassword(true)}
              >
                <ShieldCheck size={16} /> Ubah kata sandi
              </button>
            </div>
          </section>
          <section className="panel">
            <div className="panel-heading">
              <h2>
                <Settings2 size={18} /> Aturan perhitungan
              </h2>
            </div>
            <div className="settings-rules">
              <div>
                <span>Mata uang</span>
                <b>IDR · bilangan bulat rupiah</b>
              </div>
              <div>
                <span>Pajak</span>
                <b>Eksklusif, setelah diskon</b>
              </div>
              <div>
                <span>Pembulatan</span>
                <b>Rp1 per baris transaksi</b>
              </div>
              <div>
                <span>HPP demo</span>
                <b>Rata-rata bergerak per cabang</b>
              </div>
              <div>
                <span>Pembayaran non-tunai</span>
                <b>Pencatatan manual</b>
              </div>
              <p>
                Tarif pajak, zona waktu, dan stok negatif dapat diatur pada
                halaman Cabang. Kebijakan ini merupakan asumsi implementasi
                demo.
              </p>
            </div>
          </section>
        </div>
      </div>
      {password && (
        <Modal title="Ubah kata sandi" onClose={() => setPassword(false)}>
          <DataForm
            initial={{
              current_password: "",
              password: "",
              password_confirmation: "",
            }}
            fields={[
              {
                key: "current_password",
                label: "Kata sandi saat ini",
                type: "password",
                required: true,
              },
              {
                key: "password",
                label: "Kata sandi baru",
                type: "password",
                required: true,
                help: "Minimal 10 karakter.",
              },
              {
                key: "password_confirmation",
                label: "Konfirmasi kata sandi baru",
                type: "password",
                required: true,
              },
            ]}
            onClose={() => setPassword(false)}
            onSave={async (d) => {
              await send("/auth/password", d);
              setToken("");
              window.dispatchEvent(new Event("pos:unauthorized"));
              toast("Kata sandi diubah. Silakan masuk kembali.");
            }}
          />
        </Modal>
      )}
    </>
  );
}
