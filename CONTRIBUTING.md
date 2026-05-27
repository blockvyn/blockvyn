# Contributing to Blockvyn

First — thanks for considering a contribution. Blockvyn is built by Vyners, for Vyners.

This document outlines the basics of how to contribute code, report bugs, and suggest features.

## 🧭 Code of Conduct

Be excellent to each other. Harassment, hate speech, or destructive behavior will not be tolerated. We're here to build, not to fight.

## 🐛 Reporting Bugs

Before opening an issue:

1. **Search existing issues** to avoid duplicates
2. **Reproduce the bug** consistently
3. **Provide context** — browser, OS, environment

When you open an issue, include:
- Clear title (e.g. "OTP email not received in Gmail")
- Steps to reproduce
- Expected behavior
- Actual behavior
- Screenshots / network logs if relevant
- Environment (Hostinger plan, browser version, etc.)

## ✨ Suggesting Features

Open an issue with the label `enhancement`. Describe:
- The problem the feature solves
- A clear use case
- Possible implementation approach (optional)
- Why it fits the Blockvyn vision (trust layer for AI × Web3)

## 🔧 Pull Requests

### Setup

```bash
# Fork & clone
git clone https://github.com/YOUR_USERNAME/blockvyn.git
cd blockvyn

# Create a feature branch
git checkout -b feature/your-feature-name

# Copy env
cp .env.example .env
# Fill in your credentials

# Start local server
php -S localhost:8000
```

### Coding Guidelines

**HTML/CSS**:
- Use Tailwind utility classes (no custom CSS unless necessary)
- Maintain the purple `#A855F7` brand color
- Mobile-first responsive design
- Match existing component patterns

**JavaScript**:
- Vanilla JS only (no React/Vue/jQuery)
- No build step required
- Use `fetch` (not XMLHttpRequest)
- Use `async/await` (not `.then()` chains where avoidable)

**PHP**:
- PHP 8.0+ syntax (typed properties, match expressions where applicable)
- No external dependencies (no Composer/PHPMailer)
- Use the helpers in `api/config.php` (`env()`, `jsonResponse()`, `jsonError()`)
- Always validate input
- Never trust user-provided data

**Security**:
- Never log secrets
- Always validate auth tokens via `verifyAuthToken()` in API endpoints that need it
- Use `hash_equals()` for token comparison (timing-safe)
- Rate-limit anything that costs money (Anthropic API, SMTP)

### Commit Messages

Use [Conventional Commits](https://www.conventionalcommits.org/) style:

```
feat: add multi-language support to whitepaper
fix: handle SMTP timeout gracefully in send-otp.php
docs: clarify Hostinger .env placement in README
refactor: extract OTP rate-limit into shared helper
chore: bump tailwind CDN version
```

### Pull Request Process

1. Update `README.md` if you change behavior or add new env vars
2. Test your changes manually (no automated test suite yet)
3. Open a PR against the `main` branch
4. Describe what changed and why
5. Link related issues with `Closes #123`

## 🔐 Security Issues

**Do not open public issues for security vulnerabilities.**

Email security concerns directly to `security@blockvyn.xyz`. We aim to respond within 48 hours.

## 🪙 Token / Financial Topics

This repo is the **website + infrastructure code**. It is not financial advice.

Token-related discussions (price, listings, partnerships) belong on:
- [Telegram](https://t.me/blockvyn)
- [X / Twitter](https://x.com/blockvyn)

GitHub issues are for code, not speculation.

## 📜 License

By contributing, you agree that your contributions will be licensed under the [MIT License](LICENSE).

---

Thanks again. Build with us. Launch with proof.

— The Blockvyn Team
