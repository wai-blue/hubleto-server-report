import React, { useState } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import LookupInput from '@hubleto/react-ui/components/fc/Inputs/Lookup';

const componentName = 'ServerStatusScript'; // must be the same as the exported const
const parentApp = 'Hubleto/App/External/WaiBlue/ServerReport';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** Namespace of this app, as expected by `api/call` (see Api app, Controllers\Call). */
const appNamespace = 'Hubleto\\App\\External\\WaiBlue\\ServerReport';

/** Name of the API controller which stores the health status and the application stack (Controllers\Api\ServerStatus). */
const apiController = 'ServerStatus';

/** Platform of the server: decides the script and the installation guide. */
type ServerPlatform = 'linux' | 'windows';

/** Paths of the script and the names of the system user, cron job and scheduled task on the server, used in the guides. */
const linuxScriptPath = '/opt/hubleto/health-status.py';
const linuxSystemUser = 'hubleto-health';
const linuxCronFile = '/etc/cron.d/hubleto-health-status';
const windowsScriptFolder = 'C:\\ProgramData\\Hubleto';
const windowsScriptPath = windowsScriptFolder + '\\health-status.py';
const windowsTaskName = 'Hubleto health status';

interface ServerStatusScriptProps {
  uid: string,
  serverUid: string,
  serverName: string,
}

/** Returns the absolute URL of the project, without the trailing slash. */
const projectUrl = (): string => {
  return new URL(globalThis.hubleto.config.projectUrl, window.location.href).href.replace(/\/+$/, '');
}

/** Returns date and time in the given number of days, formatted for the API key (valid_until). */
const dateTimeInDays = (days: number): string => {
  const d = new Date(Date.now() + days * 86400000);
  const p = (n: number) => String(n).padStart(2, '0');
  return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
}

/** Part of both scripts: connection to Hubleto and thresholds of the overall status. */
const scriptConfig = (serverUid: string, apiKey: string): string => {
  return String.raw`HUBLETO_URL = ${JSON.stringify(projectUrl())}
API_KEY = ${JSON.stringify(apiKey || 'PASTE-THE-API-KEY-HERE')}
SERVER_UID = ${JSON.stringify(serverUid)}
APP = ${JSON.stringify(appNamespace)}

# thresholds of the overall status, in percent (CPU, memory, disk)
WARNING_PERCENT = 80
CRITICAL_PERCENT = 90

OVERALL_OK = 1
OVERALL_WARNING = 2
OVERALL_CRITICAL = 3
`;
}

/** Part of both scripts: CPU usage, versions of applications, sending of the status. Uses functions of the platform part. */
const scriptCommon = (): string => {
  return String.raw`
def cpu_percent(interval=1.0):
    idle1, total1 = cpu_times()
    time.sleep(interval)
    idle2, total2 = cpu_times()
    total = total2 - total1
    return round(100.0 * (total - (idle2 - idle1)) / total, 1) if total > 0 else 0.0


def system_status():
    disks = {path: disk_percent(path) for path in DISKS}
    status = {
        "uptime_days": uptime_days(),
        "cpu_percent": cpu_percent(),
        "memory_percent": memory_percent(),
        "disk_percent": max(disks.values()),
    }
    if hasattr(os, "getloadavg"):
        status["load_avg"] = round(os.getloadavg()[0], 2)
    if len(disks) > 1:
        for path, percent in disks.items():
            status["disk_percent " + path] = percent
    return status


def find_executable(candidate):
    """Path of an executable: a name searched in SEARCH_PATH, or the last match of a glob pattern of an absolute path."""
    if "/" in candidate:
        matches = sorted(glob.glob(candidate))
        return matches[-1] if matches else None
    return shutil.which(candidate, path=SEARCH_PATH)


def command_version(candidates, args, pattern):
    """Version from the output of the first of the executables which exists and prints it, or None."""
    for candidate in candidates:
        executable = find_executable(candidate)
        if not executable:
            continue
        try:
            result = subprocess.run([executable] + args, stdin=subprocess.DEVNULL, capture_output=True, text=True, errors="replace", timeout=10)
        except (OSError, subprocess.SubprocessError):
            continue
        match = re.search(pattern, result.stdout + result.stderr)
        if match:
            return match.group(1)
    return None


def tomcat_version(patterns):
    """Version of Tomcat from the manifest of catalina.jar, or None."""
    for pattern in patterns:
        for jar in sorted(glob.glob(pattern), reverse=True):
            try:
                with zipfile.ZipFile(jar) as z:
                    match = re.search(r"Implementation-Version:\s*(\S+)", z.read("META-INF/MANIFEST.MF").decode("utf-8", "replace"))
            except (OSError, KeyError, zipfile.BadZipFile):
                continue
            if match:
                return match.group(1)
    return None


def main():
    status = system_status()

    highest = max(status["cpu_percent"], status["memory_percent"], status["disk_percent"])
    if highest >= CRITICAL_PERCENT:
        overall = OVERALL_CRITICAL
    elif highest >= WARNING_PERCENT:
        overall = OVERALL_WARNING
    else:
        overall = OVERALL_OK

    stack = {name: version for name, version in application_stack().items() if version}

    body = json.dumps({
        "app": APP,
        "controller": "${apiController}",
        "vars": {"serverUid": SERVER_UID, "overall": overall, "status": status, "applicationStack": stack},
    }).encode("utf-8")

    request = urllib.request.Request(
        HUBLETO_URL + "/api/call",
        data=body,
        method="POST",
        headers={"Content-Type": "application/json", "X-Api-Key": API_KEY},
    )

    try:
        with urllib.request.urlopen(request, timeout=30) as response:
            print(response.read().decode("utf-8"))
    except urllib.error.HTTPError as e:
        print("Hubleto refused the server status: HTTP", e.code, e.read().decode("utf-8"), file=sys.stderr)
        sys.exit(1)
    except urllib.error.URLError as e:
        print("Hubleto is not reachable:", e.reason, file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()
`;
}

/** Returns the Python script for Linux which sends the health status and the application stack of the server. Uses only the standard library of Python 3. */
const linuxScript = (serverUid: string, serverName: string, apiKey: string): string => {
  return String.raw`#!/usr/bin/env python3
# Hubleto: status of the Linux server "${serverName.replace(/\s+/g, ' ')}"
# Sends uptime, load, CPU, memory and disk usage (Server report > Health history) and versions
# of installed applications (Server report > Application stack) to Hubleto.
# Requires only Python 3 (no other packages). Run it regularly, e.g. every 5 minutes by cron.

import glob
import json
import os
import platform
import re
import shutil
import subprocess
import sys
import time
import urllib.error
import urllib.request
import zipfile

` + scriptConfig(serverUid, apiKey) + String.raw`
# mount points to check, disk_percent is the usage of the fullest one
DISKS = ["/"]

# cron runs scripts with a short PATH, server binaries (apache2, nginx, sshd, ...) are often in sbin
SEARCH_PATH = os.pathsep.join([os.environ.get("PATH", ""), "/usr/local/sbin", "/usr/local/bin", "/usr/sbin", "/usr/bin", "/sbin", "/bin"])


def uptime_days():
    with open("/proc/uptime") as f:
        return round(float(f.read().split()[0]) / 86400, 2)


def cpu_times():
    with open("/proc/stat") as f:
        values = [int(v) for v in f.readline().split()[1:]]
    idle = values[3] + (values[4] if len(values) > 4 else 0)  # idle + iowait
    return idle, sum(values)


def memory_percent():
    info = {}
    with open("/proc/meminfo") as f:
        for line in f:
            key, value = line.split(":", 1)
            info[key] = int(value.split()[0])
    total = info["MemTotal"]
    available = info.get("MemAvailable", info["MemFree"])
    return round(100.0 * (total - available) / total, 1)


def disk_percent(path):
    st = os.statvfs(path)
    used = (st.f_blocks - st.f_bfree) * st.f_frsize
    available = st.f_bavail * st.f_frsize
    return round(100.0 * used / (used + available), 1) if used + available > 0 else 0.0  # the same as "Use%" of df


def application_stack():
    """Versions of installed applications. Applications which are not installed are not sent."""
    return {
        "Apache": command_version(["apache2", "httpd"], ["-v"], r"Apache/(\S+)"),
        "Nginx": command_version(["nginx"], ["-v"], r"nginx/(\S+)"),
        "PHP": command_version(["php"], ["-v"], r"PHP (\d\S*)"),
        "MySQL": command_version(["mysqld"], ["--version"], r"Ver (\d+\.\d+\.\d+)\b(?!-MariaDB)"),
        "MariaDB": command_version(["mariadbd", "mysqld"], ["--version"], r"(\d+\.\d+\.\d+)-MariaDB"),
        "OpenSSL": command_version(["openssl"], ["version"], r"OpenSSL (\S+)"),
        "SSH": command_version(["sshd", "ssh"], ["-V"], r"OpenSSH_([^\s,]+)"),
        "Java": command_version(["java"], ["-version"], r'version "([^"]+)"'),
        "Python": platform.python_version(),
        "Tomcat": tomcat_version(["/usr/share/tomcat*/lib/catalina.jar", "/opt/*tomcat*/lib/catalina.jar"]),
        "Rust": command_version(["rustc"], ["--version"], r"rustc (\S+)"),
        "Node": command_version(["node", "nodejs"], ["--version"], r"v(\d\S*)"),
        "Docker": command_version(["docker"], ["--version"], r"version ([^\s,]+)"),
    }
` + scriptCommon();
}

/** Returns the Python script for Windows which sends the health status and the application stack of the server. Uses only the standard library of Python 3. */
const windowsScript = (serverUid: string, serverName: string, apiKey: string): string => {
  return String.raw`# Hubleto: status of the Windows server "${serverName.replace(/\s+/g, ' ')}"
# Sends uptime, CPU, memory and disk usage (Server report > Health history) and versions
# of installed applications (Server report > Application stack) to Hubleto.
# Requires only Python 3 (no other packages). Run it regularly, e.g. every 5 minutes by Task Scheduler.

import ctypes
import ctypes.wintypes
import glob
import json
import os
import platform
import re
import shutil
import subprocess
import sys
import time
import urllib.error
import urllib.request
import zipfile

` + scriptConfig(serverUid, apiKey) + String.raw`
# drives to check, disk_percent is the usage of the fullest one
DISKS = ["C:\\"]

# applications installed as services are often not in PATH, see also the paths in application_stack()
SEARCH_PATH = os.environ.get("PATH", "")

KERNEL32 = ctypes.windll.kernel32
KERNEL32.GetTickCount64.restype = ctypes.c_ulonglong


class MEMORYSTATUSEX(ctypes.Structure):
    _fields_ = [
        ("dwLength", ctypes.c_ulong),
        ("dwMemoryLoad", ctypes.c_ulong),
        ("ullTotalPhys", ctypes.c_ulonglong),
        ("ullAvailPhys", ctypes.c_ulonglong),
        ("ullTotalPageFile", ctypes.c_ulonglong),
        ("ullAvailPageFile", ctypes.c_ulonglong),
        ("ullTotalVirtual", ctypes.c_ulonglong),
        ("ullAvailVirtual", ctypes.c_ulonglong),
        ("ullAvailExtendedVirtual", ctypes.c_ulonglong),
    ]


def uptime_days():
    return round(KERNEL32.GetTickCount64() / 86400000, 2)


def cpu_times():
    idle, kernel, user = ctypes.wintypes.FILETIME(), ctypes.wintypes.FILETIME(), ctypes.wintypes.FILETIME()
    KERNEL32.GetSystemTimes(ctypes.byref(idle), ctypes.byref(kernel), ctypes.byref(user))
    value = lambda t: (t.dwHighDateTime << 32) | t.dwLowDateTime
    return value(idle), value(kernel) + value(user)  # kernel time includes idle time


def memory_percent():
    memory = MEMORYSTATUSEX()
    memory.dwLength = ctypes.sizeof(MEMORYSTATUSEX)
    KERNEL32.GlobalMemoryStatusEx(ctypes.byref(memory))
    return round(100.0 * (memory.ullTotalPhys - memory.ullAvailPhys) / memory.ullTotalPhys, 1)


def disk_percent(path):
    usage = shutil.disk_usage(path)
    return round(100.0 * usage.used / usage.total, 1) if usage.total > 0 else 0.0


def application_stack():
    """Versions of installed applications, searched in PATH and in usual installation folders. Applications which are not installed are not sent."""
    return {
        "Apache": command_version(["httpd", "C:/Apache24/bin/httpd.exe", "C:/Program Files/Apache*/bin/httpd.exe", "C:/xampp/apache/bin/httpd.exe"], ["-v"], r"Apache/(\S+)"),
        "Nginx": command_version(["nginx", "C:/nginx*/nginx.exe"], ["-v"], r"nginx/(\S+)"),
        "PHP": command_version(["php", "C:/php*/php.exe", "C:/Program Files/PHP*/php.exe", "C:/xampp/php/php.exe"], ["-v"], r"PHP (\d\S*)"),
        "MySQL": command_version(["mysqld", "C:/Program Files/MySQL/MySQL Server */bin/mysqld.exe"], ["--version"], r"Ver (\d+\.\d+\.\d+)\b(?!-MariaDB)"),
        "MariaDB": command_version(["mariadbd", "mysqld", "C:/Program Files/MariaDB */bin/mariadbd.exe", "C:/Program Files/MariaDB */bin/mysqld.exe", "C:/xampp/mysql/bin/mysqld.exe"], ["--version"], r"(\d+\.\d+\.\d+)-MariaDB"),
        "OpenSSL": command_version(["openssl", "C:/Program Files/OpenSSL*/bin/openssl.exe"], ["version"], r"OpenSSL (\S+)"),
        "SSH": command_version(["sshd", "ssh", "C:/Windows/System32/OpenSSH/sshd.exe", "C:/Program Files/OpenSSH*/sshd.exe"], ["-V"], r"OpenSSH_(?:for_Windows_)?([^\s,]+)"),
        "Java": command_version(["java", "C:/Program Files/Java/*/bin/java.exe", "C:/Program Files/Eclipse Adoptium/*/bin/java.exe"], ["-version"], r'version "([^"]+)"'),
        "Python": platform.python_version(),
        "Tomcat": tomcat_version(["C:/Program Files/Apache Software Foundation/Tomcat*/lib/catalina.jar", "C:/tomcat*/lib/catalina.jar", "C:/xampp/tomcat/lib/catalina.jar"]),
        "Rust": command_version(["rustc"], ["--version"], r"rustc (\S+)"),
        "Node": command_version(["node", "C:/Program Files/nodejs/node.exe"], ["--version"], r"v(\d\S*)"),
        "Docker": command_version(["docker", "C:/Program Files/Docker/Docker/resources/bin/docker.exe"], ["--version"], r"version ([^\s,]+)"),
    }
` + scriptCommon();
}

/** Returns the shell commands which install the script and the cron job on Debian. */
const debianCommands = (): string => {
  return [
    '# 1. Python 3 (installed on most Debian servers already)',
    'sudo apt install python3',
    '',
    '# 2. System user without login, which runs the script',
    'sudo useradd --system --no-create-home --shell /usr/sbin/nologin ' + linuxSystemUser,
    '',
    '# 3. The script: paste it, save and close the editor (Ctrl+O, Enter, Ctrl+X)',
    'sudo mkdir -p ' + linuxScriptPath.replace(/\/[^/]+$/, ''),
    'sudo nano ' + linuxScriptPath,
    'sudo chown ' + linuxSystemUser + ': ' + linuxScriptPath,
    'sudo chmod 0700 ' + linuxScriptPath,
    '',
    '# 4. Test: prints {"status": "success", ...}',
    'sudo -u ' + linuxSystemUser + ' python3 ' + linuxScriptPath,
    '',
    '# 5. Cron job: every 5 minutes',
    "echo '*/5 * * * * " + linuxSystemUser + ' /usr/bin/python3 ' + linuxScriptPath + " > /dev/null' | sudo tee " + linuxCronFile,
  ].join('\n');
}

/** Returns the PowerShell commands which install the script and the scheduled task on Windows. */
const windowsCommands = (): string => {
  return [
    '# Run in PowerShell as Administrator.',
    '',
    '# 1. Python 3 for all users, then open a new PowerShell as Administrator.',
    '#    Without winget: install it from https://www.python.org/downloads/windows/ with "Install for all users" and "Add python.exe to PATH".',
    'winget install --exact --id Python.Python.3.13 --scope machine',
    '',
    '# 2. Folder of the script, accessible only by Administrators, SYSTEM and LOCAL SERVICE (which runs the script)',
    'New-Item -ItemType Directory -Force ' + windowsScriptFolder,
    'icacls ' + windowsScriptFolder + ' /inheritance:r /grant:r "*S-1-5-32-544:(OI)(CI)F" "*S-1-5-18:(OI)(CI)F" "*S-1-5-19:(OI)(CI)RX"',
    '',
    '# 3. The script: paste it, save and close Notepad',
    'notepad ' + windowsScriptPath,
    '',
    '# 4. Test: prints {"status": "success", ...}',
    'python ' + windowsScriptPath,
    '',
    '# 5. Scheduled task: every 5 minutes, as LOCAL SERVICE',
    "$action = New-ScheduledTaskAction -Execute (Get-Command python).Source -Argument '" + windowsScriptPath + "'",
    '$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 5)',
    "$principal = New-ScheduledTaskPrincipal -UserId 'NT AUTHORITY\\LOCALSERVICE' -LogonType ServiceAccount",
    "Register-ScheduledTask -TaskName '" + windowsTaskName + "' -Action $action -Trigger $trigger -Principal $principal",
    '',
    '# 6. Check the task: LastTaskResult 0 means that the status was sent',
    "Start-ScheduledTask -TaskName '" + windowsTaskName + "'; Start-Sleep -Seconds 20; Get-ScheduledTaskInfo -TaskName '" + windowsTaskName + "'",
  ].join('\n');
}

/** Returns an example of the API call which sends the server status: curl for Linux, Invoke-RestMethod for Windows. */
const apiCallExample = (platform: ServerPlatform, serverUid: string, apiKey: string): string => {
  const body = JSON.stringify({
    app: appNamespace,
    controller: apiController,
    vars: {
      serverUid: serverUid,
      overall: 1,
      status: {uptime_days: 12.5, load_avg: 0.42, cpu_percent: 7.1, memory_percent: 43.2, disk_percent: 61.0},
      applicationStack: {Nginx: '1.22.1', PHP: '8.2.28', MariaDB: '10.11.11'},
      note: '',
    },
  }, null, 2);
  const key = apiKey || 'PASTE-THE-API-KEY-HERE';

  if (platform == 'windows') {
    return "$body = @'\n" + body + "\n'@\n"
      + "Invoke-RestMethod -Method Post -Uri '" + projectUrl() + "/api/call' `\n"
      + "  -ContentType 'application/json' -Headers @{ 'X-Api-Key' = '" + key + "' } -Body $body";
  } else {
    return "curl -X POST '" + projectUrl() + "/api/call' \\\n"
      + "  -H 'Content-Type: application/json' \\\n"
      + "  -H 'X-Api-Key: " + key + "' \\\n"
      + "  -d '" + body.replace(/'/g, "'\\''") + "'";
  }
}

/** Card whose body is shown after a click on its header. Collapsed by default, opened also when forceOpen becomes true. */
const FoldableCard = (props: { title: string, forceOpen?: boolean, children: any }) => {
  const [open, setOpen] = useState(false);

  React.useEffect(() => {
    if (props.forceOpen) setOpen(true);
  }, [props.forceOpen]);

  return <div className='card'>
    <div
      className='card-header cursor-pointer select-none flex gap-2 items-center justify-start'
      role='button'
      aria-expanded={open}
      onClick={() => setOpen(!open)}
    >
      <i className={'fas fa-fw ' + (open ? 'fa-chevron-down' : 'fa-chevron-right')}></i>
      <span>{props.title}</span>
    </div>
    {open ? <div className='card-body flex flex-col gap-2'>{props.children}</div> : null}
  </div>;
}

/** Preformatted text with a button which copies it to the clipboard. */
const CopyableCode = (props: { code: string }) => {
  const [copied, setCopied] = useState(false);

  return <div>
    <button
      className='btn btn-small btn-add-outline'
      onClick={() => {
        navigator.clipboard.writeText(props.code).then(() => {
          setCopied(true);
          setTimeout(() => setCopied(false), 2000);
        });
      }}
    >
      <span className='icon'><i className={'fas ' + (copied ? 'fa-check' : 'fa-copy')}></i></span>
      <span className='text'>{copied ? T.translate('Copied') : T.translate('Copy')}</span>
    </button>
    <pre className='mt-2 text-xs bg-gray-50 dark:bg-slate-800 p-2 overflow-auto max-h-[16rem] whitespace-pre'>{props.code}</pre>
  </div>;
}

/**
 * CreateApiKeyModal: creates an API key permitted to call only Controllers\Api\ServerStatus and generates it.
 * Uses the endpoints of the Api app (api/keys/apply-example, api/keys/{id}/secret), so only administrators can use it.
 */
const CreateApiKeyModal = (props: { uid: string, serverName: string, onClose: () => void, onCreated: (key: string, idKey: number) => void }) => {
  const [idUser, setIdUser] = useState<number>(0);
  const [idCompany, setIdCompany] = useState<number>(0);
  const [ipWhitelist, setIpWhitelist] = useState<string>('');
  const [creating, setCreating] = useState(false);
  const [error, setError] = useState<any>(null);

  const onError = (err: any) => { setCreating(false); setError(err); };

  const createKey = () => {
    setCreating(true);
    setError(null);

    request.post(
      'api/keys/apply-example',
      {
        idKey: 0,
        values: {
          is_enabled: 1,
          valid_until: dateTimeInDays(365),
          id_on_behalf_of_user: idUser,
          id_on_behalf_of_company: idCompany,
          oauth_client_id: '',
          oauth_required_scope: '',
          rate_limit_max_requests: 60,
          rate_limit_period: 3600,
          ip_address_whitelist: ipWhitelist,
          notes: T.translate('Status of the server "{{ server }}", sent by a script on the server.').replace('{{ server }}', props.serverName),
        },
        permissions: [{app: appNamespace, controller: apiController}],
      },
      {},
      (data: any) => {
        request.post(
          'api/keys/' + data.idKey + '/secret',
          {action: 'generate'},
          {},
          (secret: any) => {
            setCreating(false);
            props.onCreated(secret.key, secret.idKey);
          },
          onError
        );
      },
      onError
    );
  }

  return <Modal
    uid={props.uid}
    type='centered'
    title={T.translate('Create API key')}
    renderHeader={true}
    renderCloseButton={true}
    onClose={() => props.onClose()}
  >
    <div className='flex flex-col gap-2'>
      <div className='alert alert-info'>
        {T.translate('The key is valid for 1 year, allows at most 60 calls per hour and may call only the API controller which stores the server status. Only administrators can create API keys.')}
      </div>
      <div>
        <div className='text-sm'>{T.translate('On behalf of user')}</div>
        <LookupInput
          uid={props.uid + '_user'}
          model='Hubleto/App/Community/Auth/Models/User'
          value={idUser}
          onChange={(input: any, value: any) => setIdUser(Number(value) || 0)}
        />
        <div className='text-xs text-gray-500'>{T.translate('An active user who is not an administrator. Health statuses and changes of the application stack are recorded as made by this user.')}</div>
      </div>
      <div>
        <div className='text-sm'>{T.translate('On behalf of company')}</div>
        <LookupInput
          uid={props.uid + '_company'}
          model='Hubleto/App/Community/Settings/Models/Company'
          value={idCompany}
          onChange={(input: any, value: any) => setIdCompany(Number(value) || 0)}
        />
      </div>
      <div>
        <div className='text-sm'>{T.translate('IP address of the server (optional)')}</div>
        <input
          className='w-full'
          value={ipWhitelist}
          placeholder='203.0.113.7'
          onChange={(e) => setIpWhitelist(e.currentTarget.value)}
        />
        <div className='text-xs text-gray-500'>{T.translate('If set, the key works only from this IP address.')}</div>
      </div>
      {error ? <div className='alert alert-danger'>{error.message ?? error.error ?? T.translate('The API key could not be created.')}</div> : null}
      <div>
        <button
          className='btn btn-add'
          disabled={creating || idUser <= 0 || idCompany <= 0}
          onClick={createKey}
        >
          <span className='icon'><i className='fas fa-key'></i></span>
          <span className='text'>{creating ? T.translate('Creating...') : T.translate('Create and generate the key')}</span>
        </button>
      </div>
    </div>
  </Modal>;
}

/** ServerStatusScript: Python script sending the health status and the application stack of the server, and a guide to install it (tab of FormServer). */
const ServerStatusScript = (props: ServerStatusScriptProps) => {
  const [showCreateKey, setShowCreateKey] = useState(false);
  const [apiKey, setApiKey] = useState<string>('');
  const [idKey, setIdKey] = useState<number>(0);
  const [platform, setPlatform] = useState<ServerPlatform>('linux');

  const platforms: Array<{platform: ServerPlatform, icon: string, title: string}> = [
    {platform: 'linux', icon: 'fa-brands fa-linux', title: T.translate('Linux (Debian)')},
    {platform: 'windows', icon: 'fa-brands fa-windows', title: T.translate('Windows')},
  ];

  return <div className='flex flex-col gap-4 mt-2'>
    <div className='alert alert-info'>
      {T.translate('A script on the server can send its status to Hubleto regularly: uptime, load, CPU, memory and disk usage appear in the tab Health history, versions of installed applications in the tab Application stack.')}
    </div>

    <div className='flex gap-2 items-center flex-wrap'>
      <span>{T.translate('Platform of the server')}:</span>
      <div className='btn-group'>
        {platforms.map((item) => <button
          key={item.platform}
          className={'btn ' + (platform == item.platform ? 'btn-primary' : 'btn-transparent')}
          onClick={() => setPlatform(item.platform)}
        >
          <span className='icon'><i className={item.icon}></i></span>
          <span className='text'>{item.title}</span>
        </button>)}
      </div>
    </div>

    <FoldableCard title={T.translate('Step 1: API key')}>
      <div>{T.translate('The script authenticates with an API key. Calls made with the key run on behalf of the user of the key, so prepare a dedicated user first (e.g. "API - server monitoring"):')}</div>
      <ul className='list-disc ml-4'>
        <li>{T.translate('not an administrator,')}</li>
        <li>{T.translate('with access to the Server report app and to the company of this server (Settings > Users),')}</li>
        <li>{T.translate('with a role permitting the API controller ServerStatus of the Server report app (Settings > Roles).')}</li>
      </ul>
      <div>{T.translate('Then create the key with the button below. The key may call only the API controller which stores the server status. Alternatively, create the key in API > Keys and add the permission for the app ServerReport and the controller ServerStatus.')}</div>
      <div className='alert alert-warning'>{T.translate('The key created by the button is valid for 1 year. Then Hubleto refuses the calls of the script and the health history and the application stack of this server stop being updated. Before the key expires, rotate it in API > Keys (the old key stays valid for 7 more days) and replace API_KEY in the script on the server with the new key.')}</div>
      <div>
        <button className='btn btn-add-outline' onClick={() => setShowCreateKey(true)}>
          <span className='icon'><i className='fas fa-key'></i></span>
          <span className='text'>{T.translate('Create API key')}</span>
        </button>
      </div>
      {apiKey ? <div className='alert alert-success flex-col items-start gap-2'>
        <b>{T.translate('The API key was created and inserted into the script below. Copy the script now: the key is not shown again, only its hash is stored.')}</b>
        <pre className='font-mono text-sm select-all bg-white p-2 w-full whitespace-pre-wrap break-all'>{apiKey}</pre>
        <a className='btn btn-transparent' target='_blank' href={globalThis.hubleto.config.projectUrl + '/api/keys/' + idKey}>
          <span className='icon'><i className='fas fa-arrow-up-right-from-square'></i></span>
          <span className='text'>{T.translate('Open the key')}</span>
        </a>
      </div> : null}
      <div className='text-xs text-gray-500'>{T.translate('If OAuth is configured in API > Settings, the calls need also an access token. The script does not support it.')}</div>
    </FoldableCard>

    {props.serverUid ? null : <div className='alert alert-danger'>
      {T.translate('The server has no UID yet, so the script can not identify it. Upgrade the Server report app (database migrations) or reload the server.')}
    </div>}

    <FoldableCard title={T.translate('Step 2: Python script')} forceOpen={apiKey != ''}>
      <div>{T.translate('The script needs only Python 3. It reports the overall status Warning or Critical when CPU, memory or disk usage reaches the thresholds set at its beginning. It also sends versions of installed applications (Apache, Nginx, PHP, MySQL, MariaDB, OpenSSL, SSH, Java, Python, Tomcat, Rust, Node, Docker). When a version changes, a new record is added to the application stack and the previous one becomes history.')}</div>
      {apiKey ? null : <div className='alert alert-warning'>{T.translate('Replace PASTE-THE-API-KEY-HERE with the API key.')}</div>}
      <CopyableCode code={platform == 'windows'
        ? windowsScript(props.serverUid, props.serverName, apiKey)
        : linuxScript(props.serverUid, props.serverName, apiKey)
      } />
    </FoldableCard>

    {platform == 'windows' ? <FoldableCard title={T.translate('Step 3: Install the script and the scheduled task (Windows)')}>
      <div>{T.translate('Run these commands on the server in PowerShell as Administrator. The script runs every 5 minutes as the built-in account LOCAL SERVICE. The result of the last run is shown in Task Scheduler (Last Run Result).')}</div>
      <CopyableCode code={windowsCommands()} />
      <div>{T.translate('To stop sending the server status, delete the scheduled task "{{ task }}" and disable the API key.').replace('{{ task }}', windowsTaskName)}</div>
    </FoldableCard> : <FoldableCard title={T.translate('Step 3: Install the script and the cron job (Debian)')}>
      <div>{T.translate('Run these commands on the server. The script runs every 5 minutes as a system user without login. Errors are sent by cron to the local mail of root, if a mail server is installed.')}</div>
      <CopyableCode code={debianCommands()} />
      <div>{T.translate('To stop sending the server status, delete the file {{ file }} and disable the API key.').replace('{{ file }}', linuxCronFile)}</div>
    </FoldableCard>}

    <FoldableCard title={T.translate('Example of the API call')}>
      <div>{T.translate('Other scripts and monitoring tools can send the server status with the same API call: a POST request to api/call with the API key in the header X-Api-Key and a JSON body.')}</div>
      <CopyableCode code={apiCallExample(platform, props.serverUid, apiKey)} />
      <table className='table-default dense'>
        <tbody>
          <tr><td className='font-mono'>serverUid</td><td>{T.translate('UID of this server: {{ uid }}. Required.').replace('{{ uid }}', props.serverUid)}</td></tr>
          <tr><td className='font-mono'>overall</td><td>{T.translate('Overall status: 0 = Unknown, 1 = OK, 2 = Warning, 3 = Critical, 4 = Down. Default 0.')}</td></tr>
          <tr><td className='font-mono'>status</td><td>{T.translate('Status details: key-value pairs with simple values (numbers or texts), at most 50. Shown in the tab Health history.')}</td></tr>
          <tr><td className='font-mono'>applicationStack</td><td>{T.translate('Names and versions of installed applications, at most 50. When a version differs from the current record of the application, a new record is added to the application stack and the previous one becomes history.')}</td></tr>
          <tr><td className='font-mono'>note</td><td>{T.translate('Optional note of the health status.')}</td></tr>
        </tbody>
      </table>
      <div>{T.translate('Response on success')}:</div>
      <pre className='text-xs bg-gray-50 dark:bg-slate-800 p-2 whitespace-pre-wrap'>{'{"status": "success", "idHealthStatus": 123, "stackChanges": ["PHP"]}'}</pre>
      <div>{T.translate('On an error, the response has an HTTP status 4xx and contains "status": "error" with the reason, e.g. an invalid API key (401), a missing permission (403) or an invalid parameter (400).')}</div>
    </FoldableCard>

    {showCreateKey ? <CreateApiKeyModal
      uid={props.uid + '_create_api_key'}
      serverName={props.serverName}
      onClose={() => setShowCreateKey(false)}
      onCreated={(key: string, newIdKey: number) => {
        setApiKey(key);
        setIdKey(newIdKey);
        setShowCreateKey(false);
      }}
    /> : null}
  </div>;
}

export default ServerStatusScript;
