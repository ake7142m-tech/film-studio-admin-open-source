# Third-party asset notices

The local frontend build bundles the following packages. Full license text is included under `third-party-licenses/`.

| Package | Pinned version | License file |
|---|---:|---|
| Bootstrap | 5.3.3 | `third-party-licenses/bootstrap-MIT.txt` |
| Bootstrap Icons | 1.11.3 | `third-party-licenses/bootstrap-icons-MIT.txt` |
| `@fontsource/inter` | 5.3.0 | `third-party-licenses/fontsource-inter-OFL-1.1.txt` |
| `@fontsource/chakra-petch` | 5.3.0 | `third-party-licenses/fontsource-chakra-petch-OFL-1.1.txt` |
| `@fontsource/noto-sans-thai` | 5.3.0 | `third-party-licenses/fontsource-noto-sans-thai-OFL-1.1.txt` |

Versions are also pinned in `package-lock.json`. The CSS, JavaScript, icon fonts and typefaces are built into `public/build` and served from the application origin; the login/admin frontend does not need Google Fonts or jsDelivr at runtime.