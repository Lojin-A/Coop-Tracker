#!/usr/bin/env node

// Coop Tracker - MCP server
// Sits in front of the Dashboard & Integrations service (port 8000).
// The AI never reaches the other services, the database or any contact
// detail directly: it asks this server, and this server decides.

import { McpServer } from "@modelcontextprotocol/sdk/server/mcp.js";
import { StdioServerTransport } from "@modelcontextprotocol/sdk/server/stdio.js";
import { z } from "zod";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

// ---------- settings ----------

function loadEnv(file) {
    if (!fs.existsSync(file)) return;

    for (const line of fs.readFileSync(file, "utf8").split(/\r?\n/)) {
        const match = line.match(/^([A-Z_]+)=(.*)$/);

        if (match) process.env[match[1]] = match[2].trim();
    }
}

const here = path.dirname(fileURLToPath(import.meta.url));
loadEnv(path.join(here, ".env"));

const BASE_URL = process.env.DASHBOARD_URL || "http://127.0.0.1:8000";
const API_KEY = process.env.MCP_API_KEY || "";

// ---------- one door to the dashboard service ----------

async function call(route, options = {}) {
    const response = await fetch(BASE_URL + route, {
        ...options,
        headers: {
            "X-MCP-Key": API_KEY,
            Accept: "application/json",
            ...(options.headers || {}),
        },
    });

    const text = await response.text();
    let body;

    try {
        body = JSON.parse(text);
    } catch {
        body = { error: text.slice(0, 200) };
    }

    if (!response.ok) {
        throw new Error(body.error || "HTTP " + response.status);
    }

    return body;
}

const asText = (data) => ({
    content: [{ type: "text", text: JSON.stringify(data, null, 2) }],
});

const asError = (error) => ({
    content: [{ type: "text", text: "Error: " + error.message }],
    isError: true,
});

// ---------- the server ----------

const server = new McpServer({
    name: "coop-tracker",
    version: "1.0.0",
});

// ---------- TOOLS: actions the model may take ----------

server.tool(
    "get_training_stats",
    "Overall cooperative training statistics: active students, partner companies, average approved hours out of 640, number of late weekly reports, students per company, and which of the four services are online.",
    {},
    async () => {
        try {
            return asText(await call("/mcp/stats"));
        } catch (error) {
            return asError(error);
        }
    }
);

server.tool(
    "list_late_reports",
    "List the students whose weekly report is overdue. Each row gives the placement id, student name, company, week number, how many days late, and whether a reminder can be delivered. Contact details are never exposed.",
    {},
    async () => {
        try {
            return asText(await call("/mcp/late-reports"));
        } catch (error) {
            return asError(error);
        }
    }
);

server.tool(
    "send_reminder",
    "Send a Telegram reminder to one student about their overdue weekly report. Takes only the placement id: the server looks up the student's own contact details and composes the message.",
    {
        placement_id: z
            .number()
            .int()
            .describe("The placement id, as returned by list_late_reports"),
    },
    async ({ placement_id }) => {
        try {
            return asText(
                await call("/mcp/remind", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ placement_id }),
                })
            );
        } catch (error) {
            return asError(error);
        }
    }
);

// ---------- RESOURCE: data the model may read ----------

server.resource(
    "placements",
    "coop://placements",
    {
        title: "Training placements",
        description:
            "Every training placement visible to the signed-in role: student, company, start and end date, status.",
        mimeType: "application/json",
    },
    async (uri) => {
        const data = await call("/mcp/placements");

        return {
            contents: [
                {
                    uri: uri.href,
                    mimeType: "application/json",
                    text: JSON.stringify(data, null, 2),
                },
            ],
        };
    }
);

// ---------- PROMPT: a ready-made task for the user ----------

server.prompt(
    "weekly_follow_up",
    "Review the overdue weekly reports and draft a follow-up plan for the coordinator.",
    {},
    () => ({
        messages: [
            {
                role: "user",
                content: {
                    type: "text",
                    text:
                        "You are the cooperative training coordinator's assistant.\n\n" +
                        "1. Call get_training_stats and summarise the current state of the training programme in two sentences.\n" +
                        "2. Call list_late_reports and list the overdue students, most overdue first.\n" +
                        "3. Say which of them can be reminded automatically, and ask me before sending anything.",
                },
            },
        ],
    })
);

// ---------- start ----------

await server.connect(new StdioServerTransport());
