export type Row = Record<string, any>;
export type User = {
  id: number;
  name: string;
  email: string;
  role: string;
  permissions: string[];
  branch_ids: number[];
};
let token = sessionStorage.getItem("smartpos.token") || "";
export function setToken(value: string) {
  token = value;
  value
    ? sessionStorage.setItem("smartpos.token", value)
    : sessionStorage.removeItem("smartpos.token");
}
export async function api<T = any>(
  path: string,
  options: RequestInit = {},
  key?: string,
): Promise<T> {
  const response = await fetch(`/api${path}`, {
    ...options,
    headers: {
      Accept: "application/json",
      ...(options.body ? { "Content-Type": "application/json" } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...(key ? { "Idempotency-Key": key } : {}),
      ...options.headers,
    },
  });
  if (response.status === 401) {
    setToken("");
    window.dispatchEvent(new Event("pos:unauthorized"));
  }
  const data = await response.json();
  if (!response.ok) {
    const detail = data.errors
      ? Object.values(data.errors).flat().join(" ")
      : data.message;
    throw new Error(detail || `Permintaan gagal (${response.status}).`);
  }
  return data;
}
export async function fetchAllPages(path: string): Promise<{ data: Row[] }> {
  const url = new URL(path, window.location.origin);
  url.searchParams.set("per_page", "200");
  url.searchParams.set("page", "1");
  const first = await api<{ data: Row[]; last_page: number }>(
    url.pathname + url.search,
  );
  const rows = [...first.data];
  for (let page = 2; page <= first.last_page; page++) {
    url.searchParams.set("page", String(page));
    const next = await api<{ data: Row[] }>(url.pathname + url.search);
    rows.push(...next.data);
  }
  return { data: rows };
}
export async function send(
  path: string,
  body: unknown,
  method = "POST",
  key?: string,
) {
  const serialized = JSON.stringify(body);
  if (!key) return api(path, { method, body: serialized });
  const bytes = await crypto.subtle.digest(
    "SHA-256",
    new TextEncoder().encode(token + method + path + serialized),
  );
  const fingerprint =
    "smartpos.pending." +
    Array.from(new Uint8Array(bytes), (b) =>
      b.toString(16).padStart(2, "0"),
    ).join("");
  const stable = sessionStorage.getItem(fingerprint) || key;
  sessionStorage.setItem(fingerprint, stable);
  const result = await api(path, { method, body: serialized }, stable);
  sessionStorage.removeItem(fingerprint);
  return result;
}
export const query = (values: Row) =>
  "?" +
  new URLSearchParams(
    Object.entries(values)
      .filter(([, v]) => v !== "" && v !== undefined && v !== null)
      .map(([k, v]) => [k, String(v)]),
  ).toString();
export const money = (value: number | string = 0) =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value));
export const number = (value: number | string = 0) =>
  new Intl.NumberFormat("id-ID").format(Number(value));
export const dateTime = (value: string, tz = "Asia/Jakarta") =>
  new Intl.DateTimeFormat("id-ID", {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: tz,
  }).format(
    new Date(value.includes("T") ? value : value.replace(" ", "T") + "Z"),
  );
export const today = () =>
  new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Jakarta",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).format(new Date());
export const downloadCsv = (rows: Row[], name: string) => {
  const keys = Object.keys(rows[0] || {});
  const cell = (v: unknown) =>
    '"' +
    String(v ?? "")
      .replace(/^[=+@-]/, "' $&")
      .replaceAll('"', '""') +
    '"';
  const blob = new Blob(
    [
      "\uFEFF" +
        [
          keys.map(cell).join(";"),
          ...rows.map((r) => keys.map((k) => cell(r[k])).join(";")),
        ].join("\r\n"),
    ],
    { type: "text/csv;charset=utf-8" },
  );
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = name;
  a.click();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
};
export async function downloadReport(params: Row) {
  const response = await fetch("/api/reports/sales/export" + query(params), {
    headers: { Authorization: `Bearer ${token}`, Accept: "text/csv" },
  });
  if (!response.ok) throw new Error("Ekspor gagal. Periksa sesi dan filter.");
  const url = URL.createObjectURL(await response.blob());
  const a = document.createElement("a");
  a.href = url;
  a.download = "SmartPOS-penjualan.csv";
  a.click();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
}
