import { useEffect, useState } from "react";
import {
  LayoutDashboard,
  ShoppingBasket,
  Package,
  Boxes,
  Truck,
  Users,
  UserRoundCog,
  Store,
  ChartNoAxesCombined,
  ScrollText,
  Settings,
  LogOut,
  ChevronDown,
  ArrowUpRight,
  Bell,
  Menu,
  X,
  Check,
  ShieldCheck,
  ArrowRight,
  ScanLine,
} from "lucide-react";
import { api, send, setToken, Row, User } from "./lib/api";
import { WorkspaceContext } from "./lib/context";
import { ErrorBox, Loading, Modal } from "./components/UI";
import Dashboard from "./pages/Dashboard";
import PasswordRecovery from "./components/PasswordRecovery";
import POS from "./pages/POS";
import MasterData from "./pages/MasterData";
import Inventory from "./pages/Inventory";
import Sales from "./pages/Sales";
import Reports from "./pages/Reports";
import Audit from "./pages/Audit";
import SettingsPage from "./pages/Settings";
const nav = [
  {
    id: "dashboard",
    label: "Ringkasan",
    icon: LayoutDashboard,
    p: "reports.read",
    group: "WORKSPACE",
  },
  { id: "pos", label: "Kasir / POS", icon: ShoppingBasket, p: "sales.write" },
  { id: "sales", label: "Transaksi", icon: ScrollText, p: "sales.read" },
  {
    id: "products",
    label: "Produk",
    icon: Package,
    p: "catalog.read",
    group: "MANAJEMEN",
  },
  { id: "inventory", label: "Inventori", icon: Boxes, p: "inventory.read" },
  { id: "suppliers", label: "Pemasok", icon: Truck, p: "inventory.read" },
  { id: "customers", label: "Pelanggan", icon: Users, p: "sales.read" },
  { id: "users", label: "Tim & Akses", icon: UserRoundCog, p: "users.write" },
  { id: "branches", label: "Cabang", icon: Store, p: "branches.write" },
  {
    id: "reports",
    label: "Laporan",
    icon: ChartNoAxesCombined,
    p: "reports.read",
    group: "INSIGHT & SISTEM",
  },
  { id: "audit", label: "Audit Log", icon: ShieldCheck, p: "audit.read" },
  { id: "settings", label: "Pengaturan", icon: Settings, p: "catalog.read" },
];
function Login({ onLogin }: { onLogin: (u: User) => void }) {
  const [recovery, setRecovery] = useState(location.hash.startsWith("#reset?"));
  const closeRecovery = () => {
    setRecovery(false);
    location.hash = "";
  };
  const [email, setEmail] = useState("owner@smartpos.test");
  const [password, setPassword] = useState("SmartPOS123!");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  return (
    <div className="login">
      <section className="login-story">
        <div className="brand">
          <div className="brand-mark">
            <ScanLine />
          </div>
          smart<span>pos</span>
        </div>
        <span className="eyebrow">YOUR RETAIL, IN SYNC.</span>
        <h1>
          Lebih dekat dengan
          <br />
          bisnis Anda.
        </h1>
        <p>
          Dari transaksi pertama hingga cabang berikutnya.
          <br />
          Kelola semua, dalam satu ruang kerja.
        </p>
        <div className="login-art">
          <div className="art-receipt">
            <span>NUSANTARA MART</span>
            <hr />
            <div>
              Hari yang produktif <Check size={17} />
            </div>
            <b>
              Bisnis berjalan.
              <br />
              Anda memegang kendali.
            </b>
            <div className="art-bars">▌▌▍▌▎▌▌▍▌▎▌▌▍▌</div>
          </div>
          <div className="floating-stat">
            <span>✦</span>
            <div>
              Terhubung dalam satu sistem
              <strong>Penjualan · Stok · Laporan</strong>
            </div>
          </div>
        </div>
        <small>SMARTPOS / POINT OF SALES & RETAIL MANAGEMENT</small>
      </section>
      <section className="login-form">
        <div>
          <span className="small-label">SELAMAT DATANG KEMBALI</span>
          <h2>Masuk ke workspace</h2>
          <p>Hari baru, peluang baru untuk bisnis Anda.</p>
          <form
            onSubmit={async (e) => {
              e.preventDefault();
              setBusy(true);
              setError("");
              try {
                const d = await send("/auth/login", { email, password });
                setToken(d.token);
                onLogin(d.user);
              } catch (e) {
                setError((e as Error).message);
              } finally {
                setBusy(false);
              }
            }}
          >
            <label>
              Email
              <input
                autoComplete="username"
                className="form-control"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </label>
            <label>
              Kata sandi
              <input
                autoComplete="current-password"
                className="form-control"
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />
            </label>
            <ErrorBox message={error} />
            <button className="btn btn-primary w-100" disabled={busy}>
              {busy ? "Menghubungkan…" : "Masuk ke SmartPOS"}
              <ArrowRight size={17} />
            </button>
          </form>
          <button
            className="text-link recovery-link"
            onClick={() => setRecovery(true)}
          >
            Lupa kata sandi?
          </button>
          <div className="demo-accounts">
            <span>COBA WORKSPACE DEMO</span>
            <div>
              {["owner", "cashier", "inventory", "auditor"].map((role) => (
                <button
                  type="button"
                  className={
                    email === role + "@smartpos.test" ? "selected" : ""
                  }
                  key={role}
                  onClick={() => {
                    setEmail(role + "@smartpos.test");
                    setPassword("SmartPOS123!");
                  }}
                >
                  {role}
                </button>
              ))}
            </div>
            <small>
              Data contoh tersimpan di database lokal. Kata sandi demo:
              SmartPOS123!
            </small>
          </div>
          <div className="login-foot">
            <ShieldCheck size={15} /> Sesi terlindungi · Akses sesuai peran
          </div>
        </div>
      </section>
      {recovery && <PasswordRecovery onClose={closeRecovery} />}
    </div>
  );
}
export default function App() {
  const [user, setUser] = useState<User | null>(null);
  const [initial, setInitial] = useState(true);
  const [branches, setBranches] = useState<Row[]>([]);
  const [storeName, setStoreName] = useState("Nusantara Mart");
  const [branch, setBranchState] = useState(
    sessionStorage.getItem("smartpos.branch") || "all",
  );
  const [page, setPage] = useState(location.hash.slice(1) || "dashboard");
  const [version, setVersion] = useState(0);
  const [toastValue, setToast] = useState<{
    message: string;
    error: boolean;
  } | null>(null);
  const [mobile, setMobile] = useState(false);
  const [notifications, setNotifications] = useState<Row[] | null>(null);
  const [noticeBusy, setNoticeBusy] = useState(false);
  const can = (p: string) =>
    !!user && (user.permissions.includes("*") || user.permissions.includes(p));
  const navigate = (p: string) => {
    location.hash = p;
    setPage(p);
    setMobile(false);
  };
  const toast = (message: string, error = false) =>
    setToast({ message, error });
  useEffect(() => {
    const unauth = () => {
      setUser(null);
      setBranches([]);
    };
    window.addEventListener("pos:unauthorized", unauth);
    const hash = () => setPage(location.hash.slice(1) || "dashboard");
    window.addEventListener("hashchange", hash);
    if (sessionStorage.getItem("smartpos.token"))
      api<User>("/auth/me")
        .then(setUser)
        .catch(() => {})
        .finally(() => setInitial(false));
    else setInitial(false);
    return () => {
      window.removeEventListener("pos:unauthorized", unauth);
      window.removeEventListener("hashchange", hash);
    };
  }, []);
  useEffect(() => {
    if (!user) return;
    api("/settings")
      .then((d) => setStoreName(d.name))
      .catch(() => {});
    api("/branches")
      .then((d) => {
        setBranches(d.data);
        setBranchState((old) =>
          d.data.length === 1
            ? String(d.data[0].id)
            : old === "all" || d.data.some((x: Row) => String(x.id) === old)
              ? old
              : "all",
        );
      })
      .catch((e) => toast(e.message, true));
    if (
      !user.permissions.includes("*") &&
      !user.permissions.includes("reports.read")
    )
      navigate(user.permissions.includes("sales.write") ? "pos" : "inventory");
  }, [user?.id, version]);
  useEffect(() => {
    if (!toastValue) return;
    const timer = setTimeout(() => setToast(null), 5000);
    return () => clearTimeout(timer);
  }, [toastValue]);
  if (initial) return <Loading />;
  if (!user) return <Login onLogin={setUser} />;
  const current = nav.find((x) => x.id === page);
  const allowed = current && can(current.p);
  const activeBranch = branches.find((x) => String(x.id) === branch);
  return (
    <WorkspaceContext.Provider
      value={{
        user,
        branch,
        branches,
        setBranch: (value: string) => {
          sessionStorage.setItem("smartpos.branch", value);
          setBranchState(value);
        },
        can,
        toast,
        refresh: () => setVersion((v) => v + 1),
        version,
        navigate,
      }}
    >
      <div className="app-shell">
        {mobile && (
          <div className="sidebar-overlay" onClick={() => setMobile(false)} />
        )}
        <aside className={"sidebar " + (mobile ? "open" : "")}>
          <a
            href="#dashboard"
            className="brand"
            onClick={(e) => {
              e.preventDefault();
              navigate(can("reports.read") ? "dashboard" : "pos");
            }}
          >
            <div className="brand-mark">
              <ScanLine size={23} />
            </div>
            smart<span>pos</span>
            <span className="brand-dot" />
          </a>
          <div className="workspace-switch">
            <div className="store-icon">
              <Store size={19} />
            </div>
            <div>
              <strong>{storeName}</strong>
              <span>Retail workspace</span>
            </div>
            <ChevronDown size={15} />
          </div>
          <nav>
            {nav.map((item) =>
              can(item.p) ? (
                <div key={item.id}>
                  {item.group && <div className="nav-group">{item.group}</div>}
                  <a
                    href={"#" + item.id}
                    className={page === item.id ? "active" : ""}
                    onClick={() => {
                      setPage(item.id);
                      setMobile(false);
                    }}
                  >
                    <item.icon size={19} />
                    <span>{item.label}</span>
                    {item.id === "pos" && <kbd>POS</kbd>}
                  </a>
                </div>
              ) : null,
            )}
          </nav>
          <div className="sidebar-bottom">
            <div className="workspace-status">
              <span className="pulse-dot" /> Workspace lokal <span>v1.0</span>
            </div>
            <button className="user-card" onClick={() => navigate("settings")}>
              <span className="avatar">
                {user.name
                  .split(" ")
                  .map((n) => n[0])
                  .slice(0, 2)
                  .join("")}
              </span>
              <span>
                <strong>{user.name}</strong>
                <small>
                  {user.role === "owner" ? "Business Owner" : user.role}
                </small>
              </span>
              <ChevronDown size={15} />
            </button>
          </div>
        </aside>
        <div className="main-shell">
          <header className="topbar">
            <div className="breadcrumb">
              <button
                className="icon-button mobile-menu"
                onClick={() => setMobile(true)}
                aria-label="Buka navigasi"
              >
                <Menu size={20} />
              </button>
              <span>Workspace</span>
              <span className="slash">/</span>
              <strong>{current?.label ?? "Halaman"}</strong>
            </div>
            <div className="topbar-actions">
              <span className="today-label">
                {new Intl.DateTimeFormat("id-ID", {
                  day: "numeric",
                  month: "long",
                  year: "numeric",
                  timeZone: "Asia/Jakarta",
                }).format(new Date())}
              </span>
              <div className="branch-selector">
                <Store size={16} />
                <select
                  aria-label="Cabang aktif"
                  value={branch}
                  onChange={(e) => {
                    sessionStorage.setItem("smartpos.branch", e.target.value);
                    setBranchState(e.target.value);
                  }}
                >
                  {branches.length > 1 && (
                    <option value="all">Semua cabang</option>
                  )}
                  {branches.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.name}
                    </option>
                  ))}
                </select>
                <ChevronDown size={13} />
              </div>
              {can("inventory.read") && (
                <button
                  aria-label="Notifikasi stok"
                  className="icon-button notification-button"
                  disabled={noticeBusy}
                  onClick={async () => {
                    setNoticeBusy(true);
                    try {
                      const d = await api(
                        "/inventory/stocks?low=true&branch_id=" + branch,
                      );
                      setNotifications(d.data);
                    } catch (e) {
                      toast((e as Error).message, true);
                    } finally {
                      setNoticeBusy(false);
                    }
                  }}
                >
                  <Bell size={19} />
                  <i />
                </button>
              )}
              <button
                aria-label="Keluar"
                title="Keluar"
                className="icon-button"
                onClick={async () => {
                  try {
                    await send("/auth/logout", {});
                    setToken("");
                    setUser(null);
                  } catch (e) {
                    toast((e as Error).message, true);
                  }
                }}
              >
                <LogOut size={18} />
              </button>
            </div>
          </header>
          <main>
            {!allowed ? (
              <div className="empty-state">
                <ShieldCheck size={35} />
                <h2>Halaman tidak tersedia untuk peran Anda.</h2>
              </div>
            ) : page === "dashboard" ? (
              <Dashboard />
            ) : page === "pos" ? (
              <POS key={`${user.id}-${branch}`} />
            ) : page === "sales" ? (
              <Sales />
            ) : page === "inventory" ? (
              <Inventory />
            ) : page === "reports" ? (
              <Reports />
            ) : page === "audit" ? (
              <Audit />
            ) : page === "settings" ? (
              <SettingsPage />
            ) : (
              <MasterData key={page} entity={page} />
            )}
          </main>
          <footer className="app-footer">
            <span>
              SmartPOS <i /> Setiap transaksi, lebih berarti.
            </span>
            <span>
              {activeBranch?.name || "Seluruh cabang"} · IDR ·{" "}
              {activeBranch?.timezone || "Asia/Jakarta"}
            </span>
          </footer>
        </div>
        {toastValue && (
          <div
            role="status"
            className={"toast-message " + (toastValue.error ? "error" : "")}
          >
            <span>
              {toastValue.error ? <X size={18} /> : <Check size={18} />}
            </span>
            {toastValue.message}
            <button
              aria-label="Tutup notifikasi"
              onClick={() => setToast(null)}
            >
              <X size={16} />
            </button>
          </div>
        )}
        {notifications && (
          <Modal
            title="Perlu perhatian Anda"
            onClose={() => setNotifications(null)}
          >
            <div className="modal-body-content">
              {notifications.length ? (
                notifications.map((n) => (
                  <div className="notification-item" key={n.id}>
                    <span className="product-emoji">{n.emoji}</span>
                    <div>
                      <strong>{n.name}</strong>
                      <small>
                        {n.branch} · Minimum {n.min_stock}
                      </small>
                    </div>
                    <span className="status warning">{n.quantity} tersisa</span>
                  </div>
                ))
              ) : (
                <p>Semua stok berada di atas batas minimum.</p>
              )}
              <button
                className="btn btn-primary w-100 mt-3"
                onClick={() => {
                  setNotifications(null);
                  navigate("inventory");
                }}
              >
                Kelola inventori
                <ArrowUpRight size={16} />
              </button>
            </div>
          </Modal>
        )}
      </div>
    </WorkspaceContext.Provider>
  );
}
