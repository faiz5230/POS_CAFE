import React, { Component } from "react";
import { createRoot } from "react-dom/client";
import axios from "axios";
import Swal from "sweetalert2";
import { sum } from "lodash";

class Cart extends Component {
    constructor(props) {
        super(props);
        this.state = {
            cart: [],
            products: [],
            customers: [],
            barcode: "",
            search: "",
            customer_id: "",
            translations: {},
            activeCat: "all",
        };

        this.loadCart = this.loadCart.bind(this);
        this.handleOnChangeBarcode = this.handleOnChangeBarcode.bind(this);
        this.handleScanBarcode = this.handleScanBarcode.bind(this);
        this.handleChangeQty = this.handleChangeQty.bind(this);
        this.handleEmptyCart = this.handleEmptyCart.bind(this);

        this.loadProducts = this.loadProducts.bind(this);
        this.handleChangeSearch = this.handleChangeSearch.bind(this);
        this.handleSeach = this.handleSeach.bind(this);
        this.setCustomerId = this.setCustomerId.bind(this);
        this.handleClickSubmit = this.handleClickSubmit.bind(this);
        this.loadTranslations = this.loadTranslations.bind(this);
    }

    componentDidMount() {
        // load user cart
        this.loadTranslations();
        this.loadCustomers();
        this.loadProducts();
        this.loadCart();
    }

    // load the transaltions for the react component
    loadTranslations() {
        axios
            .get("/admin/locale/cart")
            .then((res) => {
                const translations = res.data;
                this.setState({ translations });
            })
            .catch((error) => {
                console.error("Error loading translations:", error);
                this.setState({ translations: {} });
            });
    }

    loadCustomers() {
        axios.get(`/admin/customers`, {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        }).then((res) => {
            const customers = res.data;
            this.setState({ customers });
        }).catch((error) => {
            console.error("Error loading customers:", error);
            this.setState({ customers: [] });
        });
    }

    loadProducts(search = "") {
        const query = !!search ? `?search=${search}` : "";
        axios.get(`/admin/products${query}`, {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        }).then((res) => {
            const products = res.data.data || [];
            this.setState({ products });
        }).catch((error) => {
            console.error("Error loading products:", error);
            this.setState({ products: [] });
        });
    }

    handleOnChangeBarcode(event) {
        const barcode = event.target.value;
        this.setState({ barcode });
    }

    loadCart() {
        axios.get("/admin/cart", {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        }).then((res) => {
            const cart = Array.isArray(res.data) ? res.data : [];
            this.setState({ cart });
        }).catch((error) => {
            console.error("Error loading cart:", error);
            this.setState({ cart: [] });
        });
    }
    handleScanBarcode(event) {
        event.preventDefault();
        const { barcode } = this.state;
        if (!!barcode) {
            axios
                .post("/admin/cart", { barcode })
                .then((res) => {
                    this.loadCart();
                    this.setState({ barcode: "" });
                })
                .catch((err) => {
                    Swal.fire("Error!", err.response.data.message, "error");
                });
        }
    }
    handleChangeQty(product_id, qty) {
        const cart = this.state.cart.map((c) => {
            if (c.id === product_id) {
                c.pivot.quantity = qty;
            }
            return c;
        });

        this.setState({ cart });
        if (!qty) return;

        axios
            .post("/admin/cart/change-qty", { product_id, quantity: qty })
            .then((res) => {})
            .catch((err) => {
                Swal.fire("Tidak bisa", err.response?.data?.message || "Gagal mengubah jumlah", "warning");
                this.loadCart();
            });
    }

    getTotal(cart) {
        return sum(cart.map((c) => c.pivot.quantity * c.price));
    }
    handleClickDelete(product_id) {
        axios
            .post("/admin/cart/delete", { product_id, _method: "DELETE" })
            .then((res) => {
                const cart = this.state.cart.filter((c) => c.id !== product_id);
                this.setState({ cart });
            });
    }
    handleEmptyCart() {
        axios.post("/admin/cart/empty", { _method: "DELETE" }).then((res) => {
            this.setState({ cart: [] });
        });
    }
    handleChangeSearch(event) {
        const search = event.target.value;
        this.setState({ search });
    }
    handleSeach(event) {
        if (event.keyCode === 13) {
            this.loadProducts(event.target.value);
        }
    }

    addProductToCart(barcode) {
        let product = this.state.products.find((p) => p.barcode === barcode);
        if (!!product) {
            // if product is already in cart
            let cart = this.state.cart.find((c) => c.id === product.id);
            if (!!cart) {
                // update quantity
                this.setState({
                    cart: this.state.cart.map((c) => {
                        if (
                            c.id === product.id &&
                            product.quantity > c.pivot.quantity
                        ) {
                            c.pivot.quantity = c.pivot.quantity + 1;
                        }
                        return c;
                    }),
                });
            } else {
                if (product.quantity > 0) {
                    product = {
                        ...product,
                        pivot: {
                            quantity: 1,
                            product_id: product.id,
                            user_id: 1,
                        },
                    };

                    this.setState({ cart: [...this.state.cart, product] });
                }
            }

            axios
                .post("/admin/cart", { barcode })
                .then((res) => {
                    // this.loadCart();
                })
                .catch((err) => {
                    Swal.fire("Error!", err.response.data.message, "error");
                });
        }
    }

    setCustomerId(event) {
        this.setState({ customer_id: event.target.value });
    }
    handleClickSubmit() {
        const total = this.getTotal(this.state.cart);
        if (!total) return;
        const quick = [...new Set([total, Math.ceil(total / 10000) * 10000, Math.ceil(total / 50000) * 50000, 100000].filter((v) => v >= total))].slice(0, 4);
        Swal.fire({
            title: "Terima pembayaran",
            html: `<div class="pay-total">${rupiah(total)}</div>
                   <div class="pay-methods">${[["cash", "Tunai", "fa-money-bill-wave"], ["qris", "QRIS", "fa-qrcode"], ["debit", "Kartu debit", "fa-credit-card"]].map(([v, l, ic], i) => `<label class="pay-method"><input type="radio" name="pm" value="${v}" ${i === 0 ? "checked" : ""}><span><i class="fas ${ic}"></i>${l}</span></label>`).join("")}</div>
                   <div class="pay-quick">${quick.map((v, i) => `<button type="button" class="pay-chip" data-v="${v}">${i === 0 ? "Uang pas" : rupiah(v)}</button>`).join("")}</div>
                   <input id="pay-amount" class="swal2-input pay-input" inputmode="numeric" value="${total}">
                   <div id="pay-change" class="pay-change"></div>`,
            showCancelButton: true,
            cancelButtonText: "Batal",
            confirmButtonText: "Simpan pembayaran",
            showLoaderOnConfirm: true,
            didOpen: (el) => {
                const input = el.querySelector("#pay-amount");
                const change = el.querySelector("#pay-change");
                const update = () => {
                    const v = Number(String(input.value).replace(/[^0-9]/g, "")) || 0;
                    change.innerHTML = v >= total ? `Kembalian <b>${rupiah(v - total)}</b>` : `Kurang <b>${rupiah(total - v)}</b> (dicatat sebagai bayar sebagian)`;
                };
                el.querySelectorAll(".pay-chip").forEach((b) => b.addEventListener("click", () => { input.value = b.dataset.v; update(); }));
                input.addEventListener("input", update);
                update();
                input.select();
            },
            preConfirm: () => {
                const amount = Number(String(document.getElementById("pay-amount").value).replace(/[^0-9]/g, "")) || 0;
                const payment_method = (document.querySelector("input[name=pm]:checked") || {}).value || "cash";
                return axios
                    .post("/admin/orders", { customer_id: this.state.customer_id, amount, payment_method })
                    .then((res) => { this.loadCart(); this.loadProducts(); return { amount }; })
                    .catch((err) => { Swal.showValidationMessage(err.response?.data?.message || "Gagal menyimpan"); });
            },
            allowOutsideClick: () => !Swal.isLoading(),
        }).then((result) => {
            if (result.value) {
                const kembali = result.value.amount - total;
                Swal.fire({ icon: "success", title: "Pembayaran tersimpan", html: kembali > 0 ? `Kembalian <b>${rupiah(kembali)}</b>` : "", timer: 2200, showConfirmButton: false });
            }
        });
    }
    render() {
        const { cart, products, customers, barcode, activeCat } = this.state;
        const cats = [];
        products.forEach((p) => { if (p.category && !cats.find((c) => c.id === p.category.id)) cats.push(p.category); });
        cats.sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.name.localeCompare(b.name));
        const shown = products
            .filter((p) => p.status !== false && p.status !== 0)
            .filter((p) => activeCat === "all" || (p.category && p.category.id === activeCat))
            .sort((a, b) => (a.category?.sort_order ?? 99) - (b.category?.sort_order ?? 99) || a.name.localeCompare(b.name));
        const total = this.getTotal(cart);
        const items = sum(cart.map((c) => Number(c.pivot.quantity) || 0));
        return (
            <div className="pos">
                <section className="pos-menu">
                    <div className="pos-toolbar">
                        <div className="pos-search">
                            <i className="fas fa-magnifying-glass"></i>
                            <input type="search" placeholder="Cari menu, tekan Enter" onChange={this.handleChangeSearch} onKeyDown={this.handleSeach} />
                        </div>
                        <form onSubmit={this.handleScanBarcode} className="pos-barcode">
                            <i className="fas fa-barcode"></i>
                            <input type="text" placeholder="Scan barcode" value={barcode} onChange={this.handleOnChangeBarcode} />
                        </form>
                    </div>
                    <div className="pos-chips" role="tablist">
                        <button className={"pos-chip" + (activeCat === "all" ? " active" : "")} onClick={() => this.setState({ activeCat: "all" })}>Semua <span>{products.length}</span></button>
                        {cats.map((c) => (
                            <button key={c.id} className={"pos-chip" + (activeCat === c.id ? " active" : "")} onClick={() => this.setState({ activeCat: c.id })}>
                                {c.icon ? c.icon + " " : ""}{c.name} <span>{products.filter((p) => p.category?.id === c.id).length}</span>
                            </button>
                        ))}
                    </div>
                    <div className="pos-grid">
                        {shown.map((p) => {
                            const low = Number(window.APP.warning_quantity || 5) > p.quantity;
                            const out = p.quantity <= 0;
                            const inCart = cart.find((c) => c.id === p.id);
                            return (
                                <button key={p.id} className={"pos-tile" + (out ? " out" : "") + (inCart ? " in-cart" : "")} disabled={out} onClick={() => this.addProductToCart(p.barcode)}>
                                    <span className="pos-tile-art" style={{ "--tone": p.category?.color || "#a1887f" }}>
                                        {p.image ? <img src={p.image_url} alt="" loading="lazy" /> : <i className={"fas " + iconFor(p.category?.slug)}></i>}
                                        {inCart && <span className="pos-tile-qty">{inCart.pivot.quantity}</span>}
                                    </span>
                                    <span className="pos-tile-name">{p.name}</span>
                                    <span className="pos-tile-meta">
                                        <b>{rupiah(p.price)}</b>
                                        <small className={low ? "low" : ""}>{out ? "Habis" : "Stok " + p.quantity}</small>
                                    </span>
                                </button>
                            );
                        })}
                        {!shown.length && <p className="pos-empty">Menu tidak ditemukan.</p>}
                    </div>
                </section>

                <aside className="pos-cart">
                    <div className="pos-cart-head">
                        <div>
                            <h2>Pesanan baru</h2>
                            <small>{items ? items + " item" : "Belum ada item"}</small>
                        </div>
                        {!!cart.length && <button className="pos-link" onClick={this.handleEmptyCart}>Kosongkan</button>}
                    </div>
                    <label className="pos-customer">
                        <i className="fas fa-user"></i>
                        <select onChange={this.setCustomerId} value={this.state.customer_id}>
                            <option value="">Pelanggan umum</option>
                            {customers.map((cus) => (<option key={cus.id} value={cus.id}>{`${cus.first_name} ${cus.last_name || ""}`}</option>))}
                        </select>
                    </label>
                    <ul className="pos-lines">
                        {cart.map((c) => (
                            <li key={c.id}>
                                <span className="pos-line-name"><b>{c.name}</b><small>{rupiah(c.price)}</small></span>
                                <span className="pos-stepper">
                                    <button aria-label="Kurangi" onClick={() => c.pivot.quantity > 1 ? this.handleChangeQty(c.id, Number(c.pivot.quantity) - 1) : this.handleClickDelete(c.id)}><i className={"fas " + (c.pivot.quantity > 1 ? "fa-minus" : "fa-trash-can")}></i></button>
                                    <input value={c.pivot.quantity} inputMode="numeric" onChange={(e) => this.handleChangeQty(c.id, e.target.value.replace(/[^0-9]/g, ""))} />
                                    <button aria-label="Tambah" onClick={() => this.handleChangeQty(c.id, Number(c.pivot.quantity) + 1)}><i className="fas fa-plus"></i></button>
                                </span>
                                <span className="pos-line-total">{rupiah(c.price * c.pivot.quantity)}</span>
                            </li>
                        ))}
                        {!cart.length && (
                            <li className="pos-lines-empty"><i className="fas fa-mug-hot"></i><span>Pilih menu di kiri untuk memulai pesanan.</span></li>
                        )}
                    </ul>
                    <div className="pos-total">
                        <span>Total</span>
                        <b>{rupiah(total)}</b>
                    </div>
                    <button className="pos-pay" disabled={!cart.length} onClick={this.handleClickSubmit}>
                        <i className="fas fa-wallet"></i> Bayar {cart.length ? rupiah(total) : ""}
                    </button>
                </aside>
            </div>
        );
    }
}

function rupiah(v) {
    return "Rp " + Math.round(Number(v) || 0).toLocaleString("id-ID");
}

function iconFor(slug) {
    return { coffee: "fa-mug-hot", drink: "fa-glass-water", food: "fa-bowl-food", dessert: "fa-cake-candles", snack: "fa-cookie-bite" }[slug] || "fa-utensils";
}

export default Cart;

const root = document.getElementById("cart");
if (root) {
    const rootInstance = createRoot(root);
    rootInstance.render(<Cart />);
}
