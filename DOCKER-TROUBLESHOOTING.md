# Docker pull "failed to copy" / EOF errors

If you see errors like:
```text
failed to copy: httpReadSeeker: failed open: ... EOF
```

the connection to the registry was cut. Use these steps.

## 1. Use the retry script (recommended)

From the project root in PowerShell:

```powershell
.\docker-pull-with-retry.ps1
```

This pulls each image **one at a time** with **up to 5 retries** and a 15-second delay between retries, then runs `docker compose up -d --build`. It often works when a normal `docker compose up` fails due to flaky networks.

## 2. Make Docker more resilient (optional)

In **Docker Desktop**: **Settings** → **Docker Engine** and add (or merge with your existing JSON):

```json
{
  "max-concurrent-downloads": 2,
  "max-download-attempts": 5
}
```

A copy of this fragment is in `docker/daemon.pull-options.json`. Apply, then **Apply & restart**.

## 3. If it still fails

- Try without a **VPN** or from another network (e.g. mobile hotspot).
- Set DNS to **8.8.8.8** or **1.1.1.1** (adapter or Docker Desktop → Settings → Resources → Network).
- Run `docker login` if you hit Docker Hub rate limits.
