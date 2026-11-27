import { useState } from "react";
import { Modal, DataForm } from "./UI";
import { send } from "../lib/api";
export default function PasswordRecovery({ onClose }: { onClose: () => void }) {
  const params = new URLSearchParams(location.hash.split("?")[1] || "");
  const reset = location.hash.startsWith("#reset?");
  const [message, setMessage] = useState("");
  return (
    <Modal
      title={reset ? "Atur ulang kata sandi" : "Lupa kata sandi"}
      onClose={onClose}
    >
      {message ? (
        <div className="modal-body-content">
          <p>{message}</p>
          <button className="btn btn-primary" onClick={onClose}>
            Kembali ke login
          </button>
        </div>
      ) : (
        <>
          <p className="recovery-copy">
            {reset
              ? "Masukkan kata sandi baru. Semua sesi lama akan dinonaktifkan."
              : "Masukkan email akun. Tautan verifikasi berlaku 60 menit."}
          </p>
          <DataForm
            initial={{
              email: params.get("email") || "",
              password: "",
              password_confirmation: "",
            }}
            fields={[
              {
                key: "email",
                label: "Email akun",
                type: "email",
                required: true,
              },
              ...(reset
                ? [
                    {
                      key: "password",
                      label: "Kata sandi baru",
                      type: "password",
                      required: true,
                      help: "Minimal 10 karakter.",
                    },
                    {
                      key: "password_confirmation",
                      label: "Konfirmasi kata sandi",
                      type: "password",
                      required: true,
                    },
                  ]
                : []),
            ]}
            onClose={onClose}
            submit={reset ? "Perbarui kata sandi" : "Kirim tautan verifikasi"}
            onSave={async (d) => {
              const result = await send(
                reset ? "/auth/reset-password" : "/auth/forgot-password",
                reset ? { ...d, token: params.get("token") } : d,
              );
              setMessage(result.message);
            }}
          />
        </>
      )}
    </Modal>
  );
}
