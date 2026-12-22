// =====================================================================
// assets/js/auth.js – kiểm tra nhanh form Đăng nhập / Đăng ký ngay trên trình duyệt
// Dùng ở: public/account.php (khi chưa đăng nhập), public/register.php
// CSS: mục "ĐĂNG NHẬP / ĐĂNG KÝ (.auth-*)" trong assets/css/pages/account.css
//
// CHỈ để tiện cho người dùng (báo lỗi sớm, không phải chờ tải lại trang).
// Máy chủ vẫn kiểm tra lại mọi thứ, nên đừng bỏ phần kiểm tra trong PHP.
// Không có JavaScript: trình duyệt dùng kiểm tra có sẵn (required, minlength...) và máy chủ.
//
// Cách hoạt động:
//   - Rời khỏi một ô đã gõ chữ  → kiểm tra ô đó.
//   - Ô đang báo lỗi            → kiểm tra lại mỗi lần gõ, sửa đúng là lỗi biến mất ngay.
//   - Bấm nút gửi               → kiểm tra tất cả; có lỗi thì không gửi và đưa con trỏ tới ô lỗi đầu tiên.
// Ô bị lỗi: thêm aria-invalid="true" (CSS tô viền đỏ) và hiện câu báo lỗi có biểu tượng ngay bên dưới.
// Ô mật khẩu có thêm nút con mắt để hiện / ẩn mật khẩu.
// =====================================================================
(function () {
    "use strict";

    const form = document.querySelector(".auth-form");
    if (!form) return;

    // Quy tắc của từng ô, theo id. Trả về câu báo lỗi, hoặc "" nếu ô hợp lệ.
    // Giữ cùng quy tắc với máy chủ (public/register.php) để hai bên báo giống nhau.
    const rules = {
        // Đăng nhập: chỉ kiểm tra không để trống (máy chủ không giới hạn độ dài khi đăng nhập)
        "login-username": function (value) {
            return value.trim() === "" ? "Tên đăng nhập không được bỏ trống." : "";
        },
        "login-password": function (value) {
            return value === "" ? "Mật khẩu không được bỏ trống." : "";
        },

        // Đăng ký
        "register-name": function (value) {
            return value.trim() === "" ? "Tên hiển thị không được bỏ trống." : "";
        },
        "register-username": function (value) {
            const name = value.trim();
            if (name === "") return "Tên đăng nhập không được bỏ trống.";
            if (!/^[A-Za-z0-9_.]{3,50}$/.test(name)) {
                return "Tên đăng nhập cần 3–50 ký tự: chữ không dấu, số, dấu chấm hoặc gạch dưới.";
            }
            return "";
        },
        "register-email": function (value) {
            const email = value.trim();
            // Email không bắt buộc: để trống là hợp lệ
            // Dạng "ten@mien.vn": có @, phần sau @ có ít nhất một dấu chấm, không có hai dấu chấm liền nhau
            if (email !== "" && !/^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/.test(email)) return "Email chưa đúng định dạng.";
            return "";
        },
        "register-password": function (value) {
            if (value === "") return "Mật khẩu không được bỏ trống.";
            if (value.length < 8) return "Mật khẩu cần có ít nhất 8 ký tự.";
            return "";
        },
        "register-password-confirm": function (value) {
            const password = document.getElementById("register-password");
            if (value === "") return "Mật khẩu nhập lại không được bỏ trống.";
            if (password && value !== password.value) return "Mật khẩu nhập lại chưa khớp.";
            return "";
        }
    };

    // Danh sách các ô trong form này có quy tắc
    const inputs = Array.prototype.filter.call(form.elements, function (el) {
        return Object.prototype.hasOwnProperty.call(rules, el.id);
    });

    // Tự kiểm tra thay cho bong bóng báo lỗi tiếng Anh/mặc định của trình duyệt
    form.noValidate = true;

    // Tạo sẵn một khung báo lỗi (role="alert") ngay dưới mỗi ô.
    // Khung luôn có trong trang nhưng rỗng; khi thêm câu báo lỗi vào, trình đọc màn hình sẽ đọc lên.
    inputs.forEach(function (input) {
        const box = document.createElement("div");
        box.className = "auth-error";
        box.id = input.id + "-error";
        box.setAttribute("role", "alert");
        const wrap = input.closest(".auth-input") || input;
        wrap.insertAdjacentElement("afterend", box);

        // Nối id khung lỗi vào aria-describedby (giữ id gợi ý đã có, ví dụ "...-hint")
        const described = input.getAttribute("aria-describedby");
        input.setAttribute("aria-describedby", (described ? described + " " : "") + box.id);
    });

    // Hiện hoặc xóa lỗi của một ô. Trả về true nếu ô hợp lệ.
    function check(input) {
        const message = rules[input.id](input.value);
        const box = document.getElementById(input.id + "-error");

        if (message === "") {
            input.removeAttribute("aria-invalid");
            box.textContent = "";
            return true;
        }

        input.setAttribute("aria-invalid", "true");
        // Chỉ thay nội dung khi câu báo lỗi đổi, để trình đọc màn hình không đọc lặp lại mỗi lần gõ
        const current = box.querySelector(".auth-error__msg");
        if (!current || current.textContent !== message) {
            const p = document.createElement("p");
            p.className = "auth-error__msg";
            p.textContent = message;
            box.replaceChildren(p);
        }
        return false;
    }

    inputs.forEach(function (input) {
        let edited = false; // người dùng đã gõ vào ô này chưa

        input.addEventListener("input", function () {
            edited = true;
            // Ô đang báo lỗi: kiểm tra lại ngay để lỗi biến mất khi đã sửa đúng
            if (input.getAttribute("aria-invalid") === "true") check(input);

            // Đổi mật khẩu thì kiểm tra lại ô "Nhập lại mật khẩu" (nếu ô đó đã có chữ)
            if (input.id === "register-password") {
                const confirm = document.getElementById("register-password-confirm");
                if (confirm && confirm.value !== "") check(confirm);
            }
        });

        // Rời khỏi ô: chỉ kiểm tra khi đã gõ, để không báo lỗi lúc người dùng chỉ bấm Tab đi qua
        input.addEventListener("blur", function () {
            if (edited) check(input);
        });
    });

    // ---------- Nút hiện / ẩn mật khẩu (biểu tượng con mắt) ----------
    // Tạo bằng JavaScript nên khi tắt JavaScript sẽ không có nút bấm mà không chạy.
    // Tên nút luôn là "Hiện mật khẩu"; aria-pressed cho trình đọc màn hình biết đang bật hay tắt.
    const eyes = []; // các cặp { input, button } để ẩn lại mật khẩu trước khi gửi form

    function setVisible(eye, visible) {
        eye.input.type = visible ? "text" : "password";
        eye.button.setAttribute("aria-pressed", visible ? "true" : "false");
        eye.button.title = visible ? "Ẩn mật khẩu" : "Hiện mật khẩu"; // chữ hiện khi rê chuột
    }

    Array.prototype.forEach.call(form.querySelectorAll('input[type="password"]'), function (input) {
        const wrap = input.closest(".auth-input");
        if (!wrap) return;

        const button = document.createElement("button");
        button.type = "button"; // "button" để bấm vào không gửi form
        button.className = "auth-eye";
        button.setAttribute("aria-label", "Hiện mật khẩu");
        button.setAttribute("aria-controls", input.id);

        const eye = { input: input, button: button };
        setVisible(eye, false);
        button.addEventListener("click", function () {
            setVisible(eye, input.type === "password");
        });

        wrap.classList.add("auth-input--has-eye"); // CSS chừa chỗ bên phải ô cho nút
        wrap.appendChild(button);
        eyes.push(eye);
    });

    form.addEventListener("submit", function (event) {
        let firstInvalid = null;
        inputs.forEach(function (input) {
            if (!check(input) && !firstInvalid) firstInvalid = input;
        });
        if (firstInvalid) {
            event.preventDefault(); // có lỗi: không gửi form
            firstInvalid.focus();
            return;
        }
        // Hợp lệ, sắp gửi: ẩn lại mật khẩu để trình quản lý mật khẩu nhận đúng ô mật khẩu
        eyes.forEach(function (eye) {
            setVisible(eye, false);
        });
    });
})();
