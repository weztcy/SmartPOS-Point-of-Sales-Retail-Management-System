import { useEffect, useRef, useState } from "react";
import {
  Plus,
  Minus,
  Trash2,
  Pause,
  Play,
  ShoppingBasket,
  ArrowRight,
  ScanLine,
  Store,
  CreditCard,
  Banknote,
  Wallet,
  X,
  Check,
  UserRound,
  StickyNote,
} from "lucide-react";
import { useResource, useWorkspace } from "../lib/context";
import { api, fetchAllPages, send, query, money, Row } from "../lib/api";
import {
  ErrorBox,
  Loading,
  SearchBox,
  Empty,
  Modal,
  Pagination,
} from "../components/UI";
import { PageHeading } from "./Dashboard";
import SaleDetail from "../components/SaleDetail";
type CartItem = {
  product_id: number;
  quantity: number;
  discount: number;
  name: string;
  price: number;
  stock: number;
  emoji: string;
};
export default function POS() {
  const { branch, branches, setBranch, user, toast, refresh } = useWorkspace();
  const active = branches.find((x) => String(x.id) === branch);
  const key = `smartpos.cart.${user.id}.${branch}`;
  const initial = () => {
    try {
      return JSON.parse(localStorage.getItem(key) || "{}");
    } catch {
      return {};
    }
  };
  const [cart, setCart] = useState<CartItem[]>(() => initial().items || []);
  const [discount, setDiscount] = useState<number>(
    () => initial().discount || 0,
  );
  const [customer, setCustomer] = useState<string>(
    () => initial().customer_id || "",
  );
  const [note, setNote] = useState<string>(() => initial().note || "");
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState("");
  const [page, setPage] = useState(1);
  const [payment, setPayment] = useState(false);
  const [method, setMethod] = useState("cash");
  const [received, setReceived] = useState(0);
  const [reference, setReference] = useState("");
  const [split, setSplit] = useState(false);
  const [secondAmount, setSecondAmount] = useState(0);
  const [secondMethod, setSecondMethod] = useState("qris");
  const [secondRef, setSecondRef] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [sale, setSale] = useState<number | null>(null);
  const [holdModal, setHoldModal] = useState(false);
  const [holdName, setHoldName] = useState("");
  const [holdList, setHoldList] = useState(false);
  const [drafts, setDrafts] = useState<Row[]>([]);
  const requestRef = useRef<{ body: string; key: string } | null>(null);
  const {
    data: products,
    error: productError,
    loading,
  } = useResource(
    active
      ? "/products" +
          query({
            branch_id: branch,
            category_id: category,
            search,
            active: true,
            per_page: 24,
            page,
          })
      : null,
  );
  const { data: categories } = useResource("/categories?active=true");
  const { data: customers } = useResource(
    "/customers?active=true",
    fetchAllPages,
  );
  useEffect(() => {
    localStorage.setItem(
      key,
      JSON.stringify({ items: cart, discount, customer_id: customer, note }),
    );
  }, [cart, discount, customer, note, key]);
  useEffect(() => {
    const f = (e: KeyboardEvent) => {
      if (e.key === "F2") {
        e.preventDefault();
        document
          .querySelector<HTMLInputElement>(".pos-catalog .search-box input")
          ?.focus();
      }
    };
    window.addEventListener("keydown", f);
    return () => window.removeEventListener("keydown", f);
  }, []);
  const subtotal = cart.reduce((n, i) => n + i.price * i.quantity, 0);
  const base = subtotal - cart.reduce((n, i) => n + i.discount, 0);
  let allocated = 0;
  const tax = [...cart]
    .sort((a, b) => a.product_id - b.product_id)
    .reduce((n, i, index) => {
      const share =
        index === cart.length - 1
          ? discount - allocated
          : base
            ? Math.floor(
                (discount * (i.price * i.quantity - i.discount)) / base,
              )
            : 0;
      allocated += share;
      return (
        n +
        Math.round(
          (Math.max(0, i.price * i.quantity - i.discount - share) *
            Number(active?.tax_rate || 0)) /
            10000,
        )
      );
    }, 0);
  const net = base - discount;
  const total = net + tax;
  function add(p: Row) {
    const existing = cart.find((i) => i.product_id === p.id);
    if (!active?.negative_stock && (existing?.quantity || 0) >= p.stock) {
      toast("Stok produk tidak cukup.", true);
      return;
    }
    setCart((c) =>
      c.some((i) => i.product_id === p.id)
        ? c.map((i) =>
            i.product_id === p.id ? { ...i, quantity: i.quantity + 1 } : i,
          )
        : [
            ...c,
            {
              product_id: p.id,
              quantity: 1,
              discount: 0,
              name: p.name,
              price: Number(p.price),
              stock: p.stock,
              emoji: p.emoji,
            },
          ],
    );
  }
  function change(id: number, q: number) {
    setCart((c) =>
      c.map((i) =>
        i.product_id === id
          ? {
              ...i,
              quantity: Math.max(1, Math.min(100000, q)),
              discount: Math.min(i.discount, i.price * Math.max(1, q)),
            }
          : i,
      ),
    );
  }
  async function checkout() {
    setBusy(true);
    setError("");
    try {
      const primary = total - (split ? secondAmount : 0);
      if (primary < 0 || net < 0)
        throw new Error("Periksa diskon dan alokasi pembayaran.");
      const body = {
        branch_id: Number(branch),
        customer_id: customer ? Number(customer) : null,
        discount,
        note,
        items: [...cart]
          .sort((a, b) => a.product_id - b.product_id)
          .map(({ product_id, quantity, discount }) => ({
            product_id,
            quantity,
            discount,
          })),
        payments: [
          {
            method,
            amount: primary,
            received: method === "cash" ? received : primary,
            reference: method === "cash" ? null : reference,
          },
          ...(split
            ? [
                {
                  method: secondMethod,
                  amount: secondAmount,
                  received: secondAmount,
                  reference: secondRef,
                },
              ]
            : []),
        ],
      };
      const serialized = JSON.stringify(body);
      if (requestRef.current?.body !== serialized)
        requestRef.current = { body: serialized, key: crypto.randomUUID() };
      const d = await send("/sales", body, "POST", requestRef.current!.key);
      setPayment(false);
      setCart([]);
      setDiscount(0);
      setCustomer("");
      setNote("");
      setReference("");
      setSplit(false);
      requestRef.current = null;
      refresh();
      toast("Transaksi berhasil. Stok sudah diperbarui.");
      setSale(d.id);
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  async function loadHolds() {
    setBusy(true);
    try {
      setDrafts(await api("/held-carts?branch_id=" + branch));
      setHoldList(true);
    } catch (e) {
      toast((e as Error).message, true);
    } finally {
      setBusy(false);
    }
  }
  if (!active)
    return (
      <>
        <PageHeading
          eyebrow="POINT OF SALE"
          title="Siap melayani pelanggan?"
          description="Pilih cabang tempat Anda bertugas untuk membuka kasir."
        />
        <div className="branch-choices">
          {branches
            .filter((b) => b.active)
            .map((b) => (
              <button
                className="panel"
                key={b.id}
                onClick={() => setBranch(String(b.id))}
              >
                <span className="store-icon">
                  <Store size={27} />
                </span>
                <h2>{b.name}</h2>
                <p>{b.address}</p>
                <span>
                  Buka kasir <ArrowRight size={17} />
                </span>
              </button>
            ))}
        </div>
      </>
    );
  return (
    <>
      <PageHeading
        eyebrow="POINT OF SALE"
        title="Kasir"
        description={`${active.name} · Setiap pelanggan, pengalaman yang baik.`}
      >
        <button className="btn btn-white" disabled={busy} onClick={loadHolds}>
          <Pause size={16} /> Transaksi tertahan
        </button>
      </PageHeading>
      <div className="pos-layout">
        <section className="pos-catalog">
          <div className="pos-search">
            <SearchBox
              value={search}
              onChange={(v) => {
                setSearch(v);
                setPage(1);
              }}
              placeholder="Cari nama, SKU, atau scan barcode…"
              onEnter={async () => {
                try {
                  const found = await api(
                    "/products" +
                      query({ branch_id: branch, search, active: true }),
                  );
                  const match =
                    found.data.find(
                      (p: Row) =>
                        p.sku.toLowerCase() === search.toLowerCase() ||
                        p.barcodes.includes(search),
                    ) || (found.data.length === 1 ? found.data[0] : null);
                  if (match) {
                    add(match);
                    setSearch("");
                  } else
                    toast(
                      "Produk belum ditemukan. Periksa barcode atau pilih dari daftar.",
                      true,
                    );
                } catch (e) {
                  toast((e as Error).message, true);
                }
              }}
            />
            <span>
              <ScanLine size={18} /> F2
            </span>
          </div>
          <div className="category-tabs">
            <button
              className={!category ? "active" : ""}
              onClick={() => {
                setCategory("");
                setPage(1);
              }}
            >
              Semua produk
            </button>
            {categories?.data.map((c: Row) => (
              <button
                className={category === String(c.id) ? "active" : ""}
                key={c.id}
                onClick={() => {
                  setCategory(String(c.id));
                  setPage(1);
                }}
              >
                {c.name}
              </button>
            ))}
          </div>
          <div className="catalog-caption">
            <strong>{products?.total || 0} produk tersedia</strong>
            <span>Harga belum termasuk pajak</span>
          </div>
          <ErrorBox message={productError} />
          {loading ? (
            <Loading />
          ) : (
            <>
              <div className="product-grid">
                {products?.data.map((p: Row) => (
                  <button
                    key={p.id}
                    className={
                      "product-card " +
                      (!active.negative_stock && p.stock <= 0
                        ? "unavailable"
                        : "")
                    }
                    disabled={!active.negative_stock && p.stock <= 0}
                    onClick={() => add(p)}
                  >
                    <span
                      className={"product-illustration cat-" + p.category_id}
                    >
                      {p.image_url ? (
                        <img
                          src={p.image_url}
                          alt=""
                          onError={(e) => {
                            e.currentTarget.style.display = "none";
                          }}
                        />
                      ) : (
                        <span>{p.emoji}</span>
                      )}
                      <small>{p.category}</small>
                    </span>
                    <div>
                      <span className="product-sku">{p.sku}</span>
                      <strong>{p.name}</strong>
                      <div className="product-card-bottom">
                        <b>{money(p.price)}</b>
                        <i>
                          <Plus size={16} />
                        </i>
                      </div>
                      <small className={p.stock <= p.min_stock ? "low" : ""}>
                        {p.stock} {p.unit} tersedia
                      </small>
                    </div>
                  </button>
                ))}
              </div>
              {!products?.data.length && (
                <Empty text="Produk tidak ditemukan." />
              )}
              <Pagination data={products} onPage={setPage} />
            </>
          )}
        </section>
        <aside className="cart-panel">
          <header>
            <div>
              <ShoppingBasket size={20} />
              <h2>Pesanan saat ini</h2>
              <span>{cart.reduce((n, i) => n + i.quantity, 0)}</span>
            </div>
            <button
              className="icon-button"
              aria-label="Kosongkan keranjang"
              disabled={!cart.length}
              onClick={() => {
                if (confirm("Kosongkan keranjang saat ini?")) {
                  setCart([]);
                  setDiscount(0);
                }
              }}
            >
              <Trash2 size={17} />
            </button>
          </header>
          <div className="cart-customer">
            <UserRound size={17} />
            <select
              aria-label="Pelanggan transaksi"
              value={customer}
              onChange={(e) => setCustomer(e.target.value)}
            >
              <option value="">Pelanggan umum</option>
              {customers?.data.map((c: Row) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </select>
          </div>
          <div className="cart-items">
            {cart.length ? (
              cart.map((i) => (
                <div className="cart-item" key={i.product_id}>
                  <span className="product-emoji">{i.emoji}</span>
                  <div className="cart-item-content">
                    <strong>{i.name}</strong>
                    <span>{money(i.price)}</span>
                    <div className="cart-item-controls">
                      <div className="quantity-control">
                        <button
                          aria-label={"Kurangi " + i.name}
                          onClick={() =>
                            i.quantity === 1
                              ? setCart((c) =>
                                  c.filter(
                                    (x) => x.product_id !== i.product_id,
                                  ),
                                )
                              : change(i.product_id, i.quantity - 1)
                          }
                        >
                          <Minus size={12} />
                        </button>
                        <input
                          type="number"
                          aria-label={"Kuantitas " + i.name}
                          min="1"
                          max="100000"
                          value={i.quantity}
                          onChange={(e) =>
                            change(i.product_id, Number(e.target.value))
                          }
                        />
                        <button
                          aria-label={"Tambah " + i.name}
                          onClick={() => change(i.product_id, i.quantity + 1)}
                        >
                          <Plus size={12} />
                        </button>
                      </div>
                      <b>{money(i.price * i.quantity - i.discount)}</b>
                    </div>
                    <label className="item-discount">
                      Diskon item (Rp)
                      <input
                        type="number"
                        aria-label={"Diskon " + i.name}
                        min="0"
                        max={i.price * i.quantity}
                        value={i.discount}
                        onChange={(e) =>
                          setCart((c) =>
                            c.map((x) =>
                              x.product_id === i.product_id
                                ? {
                                    ...x,
                                    discount: Math.max(
                                      0,
                                      Number(e.target.value),
                                    ),
                                  }
                                : x,
                            ),
                          )
                        }
                      />
                    </label>
                  </div>
                  <button
                    className="cart-remove"
                    aria-label={"Hapus " + i.name}
                    onClick={() =>
                      setCart((c) =>
                        c.filter((x) => x.product_id !== i.product_id),
                      )
                    }
                  >
                    <X size={14} />
                  </button>
                </div>
              ))
            ) : (
              <div className="cart-empty">
                <ShoppingBasket size={42} />
                <strong>Mulai pesanan baru</strong>
                <p>
                  Pilih produk atau scan barcode.
                  <br />
                  Keranjang Anda akan muncul di sini.
                </p>
              </div>
            )}
          </div>
          <div className="cart-bottom">
            <label className="cart-note">
              <StickyNote size={15} />
              <input
                value={note}
                maxLength={1000}
                onChange={(e) => setNote(e.target.value)}
                placeholder="Tambahkan catatan pesanan…"
                aria-label="Catatan transaksi"
              />
            </label>
            <div className="cart-calculations">
              <div>
                <span>Subtotal</span>
                <b>{money(subtotal)}</b>
              </div>
              <div>
                <span>Diskon item</span>
                <b>−{money(subtotal - base)}</b>
              </div>
              <div>
                <label htmlFor="order-discount">Diskon transaksi (Rp)</label>
                <input
                  id="order-discount"
                  type="number"
                  min="0"
                  max={base}
                  value={discount}
                  onChange={(e) =>
                    setDiscount(Math.max(0, Number(e.target.value)))
                  }
                />
              </div>
              <div>
                <span>Pajak ({active.tax_rate / 100}%)</span>
                <b>{money(tax)}</b>
              </div>
              <div className="cart-total">
                <span>Total pembayaran</span>
                <strong>{money(total)}</strong>
              </div>
            </div>
            <div className="cart-actions">
              <button
                className="btn btn-white"
                disabled={!cart.length || busy}
                onClick={() => {
                  setHoldName(
                    "Pesanan " + new Date().toLocaleTimeString("id-ID"),
                  );
                  setError("");
                  setHoldModal(true);
                }}
              >
                <Pause size={17} />
                <span>Tahan</span>
              </button>
              <button
                className="btn btn-primary"
                disabled={!cart.length || total < 0 || busy}
                onClick={() => {
                  setReceived(total);
                  setError("");
                  setPayment(true);
                }}
              >
                Bayar sekarang
                <ArrowRight size={17} />
              </button>
            </div>
            <small className="cart-safety">
              <Check size={12} /> Transaksi dan stok diperbarui bersamaan
            </small>
          </div>
        </aside>
      </div>
      {payment && (
        <Modal
          title="Selesaikan pembayaran"
          onClose={() => {
            if (!busy) setPayment(false);
          }}
        >
          <form
            onSubmit={(e) => {
              e.preventDefault();
              checkout();
            }}
          >
            <div className="modal-body-content">
              <div className="pay-total">
                <span>Total tagihan</span>
                <strong>{money(total)}</strong>
                <small>
                  {cart.length} jenis produk ·{" "}
                  {customer
                    ? customers?.data.find(
                        (c: Row) => String(c.id) === customer,
                      )?.name
                    : "Pelanggan umum"}
                </small>
              </div>
              <div className="payment-methods">
                {[
                  { id: "cash", label: "Tunai", icon: Banknote },
                  { id: "qris", label: "QRIS", icon: ScanLine },
                  { id: "debit", label: "Debit", icon: CreditCard },
                  { id: "transfer", label: "Transfer", icon: Wallet },
                ].map((m) => (
                  <button
                    key={m.id}
                    type="button"
                    className={method === m.id ? "selected" : ""}
                    onClick={() => setMethod(m.id)}
                  >
                    <m.icon size={20} />
                    {m.label}
                  </button>
                ))}
              </div>
              <label className="d-flex align-items-center gap-2 my-3">
                <input
                  className="form-check-input m-0"
                  type="checkbox"
                  checked={split}
                  onChange={(e) => setSplit(e.target.checked)}
                />{" "}
                Gabungkan dua pembayaran
              </label>
              {split && (
                <div className="split-payment">
                  <label>
                    Nominal pembayaran kedua
                    <input
                      type="number"
                      required
                      min="1"
                      max={total}
                      className="form-control"
                      value={secondAmount}
                      onChange={(e) => setSecondAmount(Number(e.target.value))}
                    />
                  </label>
                  <label>
                    Metode kedua
                    <select
                      className="form-select"
                      value={secondMethod}
                      onChange={(e) => setSecondMethod(e.target.value)}
                    >
                      <option value="qris">QRIS</option>
                      <option value="debit">Debit</option>
                      <option value="transfer">Transfer</option>
                    </select>
                  </label>
                  <label className="full">
                    Referensi kedua
                    <input
                      className="form-control"
                      value={secondRef}
                      onChange={(e) => setSecondRef(e.target.value)}
                      required
                      maxLength={120}
                    />
                  </label>
                  <p className="full m-0">
                    Sisa pembayaran utama: <b>{money(total - secondAmount)}</b>
                  </p>
                </div>
              )}
              {method === "cash" ? (
                <>
                  <label className="d-block mt-3">
                    Uang tunai diterima
                    <input
                      autoFocus
                      className="form-control money-input mt-2"
                      type="number"
                      min={total - (split ? secondAmount : 0)}
                      value={received}
                      onChange={(e) => setReceived(Number(e.target.value))}
                      required
                    />
                  </label>
                  <div className="quick-cash">
                    {[
                      total - (split ? secondAmount : 0),
                      Math.ceil(total / 50000) * 50000,
                      Math.ceil(total / 100000) * 100000,
                    ]
                      .filter((v, i, a) => a.indexOf(v) === i)
                      .map((v) => (
                        <button
                          type="button"
                          key={v}
                          onClick={() => setReceived(v)}
                        >
                          {money(v)}
                        </button>
                      ))}
                  </div>
                  <div className="change-display">
                    <span>Kembalian</span>
                    <strong>
                      {money(
                        Math.max(
                          0,
                          received - total + (split ? secondAmount : 0),
                        ),
                      )}
                    </strong>
                  </div>
                </>
              ) : (
                <>
                  <div className="notice">
                    Pembayaran {method.toUpperCase()} dicatat manual. Konfirmasi
                    dana diterima sebelum menyelesaikan transaksi.
                  </div>
                  <label className="d-block">
                    Nomor referensi pembayaran
                    <input
                      required
                      maxLength={120}
                      className="form-control mt-2"
                      value={reference}
                      onChange={(e) => setReference(e.target.value)}
                    />
                  </label>
                </>
              )}
              <ErrorBox message={error} />
            </div>
            <footer className="modal-actions">
              <button
                type="button"
                className="btn btn-light"
                disabled={busy}
                onClick={() => setPayment(false)}
              >
                Kembali
              </button>
              <button className="btn btn-primary" disabled={busy}>
                {busy ? "Memproses…" : "Konfirmasi pembayaran"}
                <Check size={17} />
              </button>
            </footer>
          </form>
        </Modal>
      )}
      {holdModal && (
        <Modal title="Tahan transaksi" onClose={() => setHoldModal(false)}>
          <form
            onSubmit={async (e) => {
              e.preventDefault();
              setBusy(true);
              try {
                await send("/held-carts", {
                  branch_id: Number(branch),
                  name: holdName,
                  cart: {
                    items: cart.map(({ product_id, quantity, discount }) => ({
                      product_id,
                      quantity,
                      discount,
                    })),
                    discount,
                    customer_id: customer ? Number(customer) : null,
                    note,
                  },
                });
                setHoldModal(false);
                setCart([]);
                setDiscount(0);
                setCustomer("");
                setNote("");
                toast("Keranjang ditahan dan dapat dilanjutkan kembali.");
              } catch (e) {
                setError((e as Error).message);
              } finally {
                setBusy(false);
              }
            }}
          >
            <div className="modal-body-content">
              <label>
                Nama pesanan
                <input
                  className="form-control mt-2"
                  value={holdName}
                  onChange={(e) => setHoldName(e.target.value)}
                  required
                  maxLength={100}
                />
              </label>
              <p className="text-secondary mt-3 mb-0">
                Stok belum dipesan atau dikurangi. Harga dan ketersediaan akan
                diperiksa saat dilanjutkan.
              </p>
              <ErrorBox message={error} />
            </div>
            <footer className="modal-actions">
              <button className="btn btn-primary" disabled={busy}>
                Simpan transaksi tertahan
              </button>
            </footer>
          </form>
        </Modal>
      )}
      {holdList && (
        <Modal title="Transaksi tertahan" onClose={() => setHoldList(false)}>
          <div className="modal-body-content">
            {drafts.length ? (
              drafts.map((d) => (
                <div className="held-cart" key={d.id}>
                  <div>
                    <strong>{d.name}</strong>
                    <small>{d.cart.items.length} jenis produk</small>
                  </div>
                  <button
                    className="btn btn-white"
                    disabled={busy}
                    onClick={async () => {
                      if (
                        cart.length &&
                        !confirm(
                          "Ganti keranjang aktif dengan transaksi tertahan ini?",
                        )
                      )
                        return;
                      setBusy(true);
                      try {
                        const res = await fetchAllPages(
                          "/products" +
                            query({ branch_id: branch, active: true }),
                        );
                        const productsById = new Map(
                          res.data.map((product) => [product.id, product]),
                        );
                        const loaded: CartItem[] = (
                          d.cart.items as CartItem[]
                        ).map((item) => {
                          const product = productsById.get(item.product_id);
                          if (!product)
                            throw new Error(
                              "Produk tidak aktif. Keranjang tertahan tetap disimpan.",
                            );
                          return {
                            ...item,
                            name: product.name,
                            price: Number(product.price),
                            stock: product.stock,
                            emoji: product.emoji,
                            discount: item.discount || 0,
                          };
                        });
                        await api("/held-carts/" + d.id, { method: "DELETE" });
                        setCart(loaded);
                        setDiscount(d.cart.discount || 0);
                        setCustomer(
                          d.cart.customer_id ? String(d.cart.customer_id) : "",
                        );
                        setNote(d.cart.note || "");
                        setHoldList(false);
                        toast("Transaksi dilanjutkan dengan harga terbaru.");
                      } catch (e) {
                        toast((e as Error).message, true);
                      } finally {
                        setBusy(false);
                      }
                    }}
                  >
                    <Play size={15} /> Lanjutkan
                  </button>
                </div>
              ))
            ) : (
              <Empty text="Belum ada transaksi tertahan." />
            )}
          </div>
        </Modal>
      )}
      {sale && <SaleDetail id={sale} onClose={() => setSale(null)} />}
    </>
  );
}
